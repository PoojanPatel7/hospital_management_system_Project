<?php
// api/ai_train_api.php - Real-Time AI Model Config, Multi-Provider Engine & Training API
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/_guard.php';
@require_once __DIR__ . '/../ai/config.php';
@require_once __DIR__ . '/../ai/ollama_client.php';
@require_once __DIR__ . '/../ai/schema_provider.php';
@require_once __DIR__ . '/../ai/intelligence_engine.php';

$auth = cp_require_auth();
if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    cp_verify_csrf();
}

$hospitalId = $auth['hospital_id'];
$staffId = $auth['staff_id'] ?: null;
$staffRole = $_SESSION['staff_role'] ?? 'Admin';

$jsonBody = cp_json_input();
$input = !empty($jsonBody) ? array_merge($_GET, $_POST, $jsonBody) : array_merge($_GET, $_POST);
$action = $action ?? $input['action'] ?? 'status';

$adminOnlyAiActions = ['save_config', 'save_ai_config', 'update_config', 'set_model', 'start_training', 'stop_training', 'pull_model', 'create_model', 'export_dataset', 'reset_config'];
if (in_array($action, $adminOnlyAiActions, true) && empty($auth['is_admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'status' => 'error', 'error' => 'Administrator privileges required to modify AI settings or training.']);
    exit;
}

$rootPaths = [
    __DIR__ . '/..',
    'D:/xampp/htdocs/Hospital Management System',
    'C:/xampp/htdocs/Hospital Management System'
];

function findExistingPath($subPath, $rootPaths) {
    foreach ($rootPaths as $r) {
        $p = rtrim($r, '/\\') . '/' . ltrim($subPath, '/\\');
        if (file_exists($p)) return $p;
    }
    return null;
}

function isAdminUserForAiConfig($staffId, $staffRole) {
    if (empty($staffId)) return true; // Hospital owner/admin login
    $roleLower = strtolower((string)$staffRole);
    return strpos($roleLower, 'admin') !== false || strpos($roleLower, 'director') !== false;
}

$pythonEnv = 'D:/ai_env/Scripts/python.exe';
if (!file_exists($pythonEnv)) {
    $pythonEnv = 'python';
}

$logFile = findExistingPath('ai/python/train_runtime.log', $rootPaths);
if (!$logFile) {
    $logFile = 'D:/xampp/htdocs/Hospital Management System/ai/python/train_runtime.log';
}

function getOllamaExecutable() {
    $candidates = [
        'C:/Users/poojan/AppData/Local/Programs/Ollama/ollama.exe',
        getenv('LOCALAPPDATA') . '/Programs/Ollama/ollama.exe',
        getenv('USERPROFILE') . '/AppData/Local/Programs/Ollama/ollama.exe',
        'C:/Program Files/Ollama/ollama.exe'
    ];
    foreach ($candidates as $c) {
        if ($c && file_exists($c)) return str_replace('/', '\\', $c);
    }
    $where = trim((string)shell_exec('where.exe ollama.exe 2>nul'));
    if (!empty($where) && file_exists(strtok($where, "\r\n"))) {
        return strtok($where, "\r\n");
    }
    return 'ollama';
}

function checkOllamaOnline($url = 'http://localhost:11434', $timeout = 1) {
    $ch = curl_init(rtrim($url, '/') . '/api/tags');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, $timeout);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeout + 1);
    $start = microtime(true);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $latency = round((microtime(true) - $start) * 1000);
    curl_close($ch);
    if ($code === 200 && $res) {
        $data = json_decode($res, true);
        return [
            'online' => true,
            'latency_ms' => $latency,
            'models' => isset($data['models']) ? array_column($data['models'], 'name') : []
        ];
    }
    return ['online' => false, 'latency_ms' => null, 'models' => []];
}

function getOllamaLoadedModels($url = 'http://localhost:11434') {
    $ch = curl_init(rtrim($url, '/') . '/api/ps');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 2);
    $res = curl_exec($ch);
    curl_close($ch);
    if ($res) {
        $data = json_decode($res, true);
        if (isset($data['models']) && is_array($data['models'])) {
            return $data['models'];
        }
    }
    return [];
}

function launchOllamaService($ollamaUrl = 'http://localhost:11434') {
    $status = checkOllamaOnline($ollamaUrl);
    if ($status['online']) {
        return ['success' => true, 'already_running' => true, 'latency_ms' => $status['latency_ms'], 'models' => $status['models']];
    }
    $exe = getOllamaExecutable();
    $cmd = 'powershell.exe -ExecutionPolicy Bypass -WindowStyle Hidden -Command "Start-Process -FilePath \'' . $exe . '\' -ArgumentList \'serve\' -WindowStyle Hidden"';
    pclose(popen($cmd . ' > NUL 2>&1', 'r'));

    for ($i = 0; $i < 12; $i++) {
        usleep(500000);
        $check = checkOllamaOnline($ollamaUrl, 1);
        if ($check['online']) {
            return ['success' => true, 'started' => true, 'latency_ms' => $check['latency_ms'], 'models' => $check['models']];
        }
    }
    return ['success' => false, 'error' => 'Timeout starting Ollama daemon service. Please ensure Ollama is installed and start `ollama serve`.'];
}

function terminateOllamaService() {
    exec('taskkill /F /IM ollama.exe /T 2>&1');
    exec('taskkill /F /IM ollama_llama_server.exe /T 2>&1');
    usleep(500000);
    $check = checkOllamaOnline();
    return ['success' => !$check['online']];
}

function launchAirLlmService($pythonExe, $rootPaths) {
    $health = checkProviderHealth(['provider' => 'airllm', 'ollama_url' => AIRLLM_URL]);
    if ($health['online']) {
        return ['success' => true, 'already_running' => true, 'message' => 'AirLLM bridge is already active on port 11435.', 'details' => $health['details'] ?? []];
    }
    $script = findExistingPath('ai/python/airllm_server.py', $rootPaths);
    if (!$script) {
        return ['success' => false, 'error' => 'airllm_server.py not found.'];
    }
    $cmd = 'powershell.exe -ExecutionPolicy Bypass -WindowStyle Hidden -Command "Start-Process -FilePath \'' . $pythonExe . '\' -ArgumentList \'"' . $script . '"\',\'--port\',\'11435\' -WindowStyle Hidden"';
    pclose(popen($cmd . ' > NUL 2>&1', 'r'));

    for ($i = 0; $i < 10; $i++) {
        usleep(500000);
        $chk = checkProviderHealth(['provider' => 'airllm', 'ollama_url' => AIRLLM_URL]);
        if ($chk['online']) {
            return ['success' => true, 'started' => true, 'message' => 'AirLLM HTTP bridge started on 127.0.0.1:11435.', 'details' => $chk['details'] ?? []];
        }
    }
    return ['success' => false, 'error' => 'Timeout starting AirLLM HTTP bridge. Run `D:\\ai_env\\Scripts\\python.exe ai/python/airllm_server.py` to view console errors.'];
}

function stopAirLlmService() {
    exec('wmic process where "CommandLine like \'%airllm_server.py%\'" call terminate 2>nul');
    usleep(300000);
    $chk = checkProviderHealth(['provider' => 'airllm', 'ollama_url' => AIRLLM_URL]);
    return ['success' => !$chk['online'], 'message' => !$chk['online'] ? 'AirLLM bridge stopped.' : 'AirLLM bridge may still be shutting down.'];
}

function warmUpAndLoadModel($model, $ollamaUrl = 'http://localhost:11434') {
    global $rootPaths;
    $ollama = checkOllamaOnline($ollamaUrl);
    if (!$ollama['online']) {
        $launch = launchOllamaService($ollamaUrl);
        if (!$launch['success']) return $launch;
        $ollama = checkOllamaOnline($ollamaUrl);
    }

    if ($model === 'hms-ai:latest' && !in_array($model, $ollama['models'], true)) {
        $modelfile = findExistingPath('ai/python/Modelfile', $rootPaths);
        if ($modelfile && file_exists($modelfile)) {
            $exe = getOllamaExecutable();
            $dir = dirname($modelfile);
            shell_exec("cd /d \"$dir\" && \"$exe\" create $model -f \"$modelfile\" 2>&1");
        }
    }

    $startTime = microtime(true);
    $ch = curl_init(rtrim($ollamaUrl, '/') . '/api/generate');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model' => $model,
        'keep_alive' => -1
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 45);
    curl_exec($ch);
    curl_close($ch);

    $loadDurationMs = round((microtime(true) - $startTime) * 1000);
    $loadedList = getOllamaLoadedModels($ollamaUrl);
    $isLoaded = false;
    $vramSize = null;
    foreach ($loadedList as $lm) {
        if (($lm['name'] ?? '') === $model || ($lm['model'] ?? '') === $model) {
            $isLoaded = true;
            if (isset($lm['size_vram'])) {
                $vramSize = round($lm['size_vram'] / (1024 * 1024 * 1024), 2) . ' GB';
            }
            break;
        }
    }

    return [
        'success' => true,
        'model' => $model,
        'loaded_in_vram' => $isLoaded,
        'load_duration_ms' => $loadDurationMs,
        'vram_size' => $vramSize
    ];
}

function unloadModelFromVram($model, $ollamaUrl = 'http://localhost:11434') {
    $ch = curl_init(rtrim($ollamaUrl, '/') . '/api/generate');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        'model' => $model,
        'keep_alive' => 0
    ]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_exec($ch);
    curl_close($ch);
    return ['success' => true, 'unloaded' => true, 'model' => $model];
}

$aiConfig = loadAiConfig($conn, $hospitalId);
$activeProvider = $aiConfig['provider'] ?? 'ollama';
$activeModel = $aiConfig['default_model'] ?? 'hms-ai:latest';
$activeEndpoint = $aiConfig['ollama_url'] ?? 'http://localhost:11434';

switch ($action) {
    case 'status':
        $health = checkProviderHealth($aiConfig);
        $providerOnline = !empty($health['online']);
        $activeModels = $health['models'] ?? [];
        $latencyMs = $health['latency_ms'] ?? null;

        $loadedModels = ($activeProvider === 'ollama' && $providerOnline) ? getOllamaLoadedModels($activeEndpoint) : [];
        $modelLoaded = false;
        $modelVramSize = null;
        if ($activeProvider === 'ollama') {
            foreach ($loadedModels as $lm) {
                $lmName = $lm['name'] ?? ($lm['model'] ?? '');
                if ($lmName === $activeModel || str_starts_with($lmName, strtok($activeModel, ':'))) {
                    $modelLoaded = true;
                    if (isset($lm['size_vram'])) {
                        $modelVramSize = round($lm['size_vram'] / (1024 * 1024 * 1024), 2) . ' GB';
                    }
                    break;
                }
            }
        } elseif ($providerOnline) {
            $modelLoaded = true;
            $modelVramSize = $activeProvider === 'openai_api' ? 'Cloud / Remote API' : 'SSD Layer Stream';
        }

        $loraPath = findExistingPath('ai/python/hms_lora_weights/adapter_model.safetensors', $rootPaths);
        $loraSizeMb = $loraPath ? round(filesize($loraPath) / (1024 * 1024), 1) : 0;

        $datasetPath = findExistingPath('ai/python/hms_training_chatml.jsonl', $rootPaths);
        $datasetCount = 0;
        if ($datasetPath && file_exists($datasetPath)) {
            $handle = fopen($datasetPath, "r");
            if ($handle) {
                while (!feof($handle)) {
                    $line = fgets($handle);
                    if (trim((string)$line) !== '') $datasetCount++;
                }
                fclose($handle);
            }
        }

        $isTraining = false;
        if (file_exists($logFile)) {
            $logContent = file_get_contents($logFile);
            if (strpos($logContent, 'TRAINING_IN_PROGRESS') !== false && strpos($logContent, 'TRAINING_FINISHED') === false && strpos($logContent, 'COMPLETED') === false) {
                $isTraining = true;
            }
        }

        $gpuProbe = [
            'name' => null,
            'vram' => null,
            'cuda_version' => null,
            'pytorch_version' => null,
            'arch' => null
        ];
        if (function_exists('shell_exec')) {
            $smiOut = @shell_exec('nvidia-smi --query-gpu=name,memory.total --format=csv,noheader 2>nul');
            if (is_string($smiOut) && trim($smiOut) !== '') {
                $firstGpu = trim(strtok(trim($smiOut), "\r\n"));
                $parts = array_map('trim', explode(',', $firstGpu));
                if (!empty($parts[0])) {
                    $gpuProbe['name'] = $parts[0];
                    $gpuProbe['vram'] = $parts[1] ?? null;
                }
            }
        }

        echo json_encode([
            'success' => true,
            'status' => $isTraining ? 'training' : 'idle',
            'provider' => $activeProvider,
            'provider_online' => $providerOnline,
            'ollama_online' => $providerOnline, // Backward-compatible flag for dashboard widgets
            'latency_ms' => $latencyMs,
            'active_models' => $activeModels,
            'loaded_models' => $loadedModels,
            'model_loaded_in_vram' => $modelLoaded,
            'model_vram_size' => $modelVramSize,
            'current_serving_model' => $activeModel,
            'medical_model' => $aiConfig['medical_model'] ?? '',
            'ollama_url' => $activeEndpoint,
            'hybrid_privacy_mode' => (bool)($aiConfig['hybrid_privacy_mode'] ?? true),
            'has_api_key' => (bool)($aiConfig['has_api_key'] ?? false),
            'lora_weights_ready' => (bool)$loraPath,
            'lora_size_mb' => $loraSizeMb,
            'dataset_examples' => $datasetCount,
            'gpu' => $gpuProbe,
            'hyperparameters' => [
                'base_model' => $activeModel,
                'lora_trained' => (bool)$loraPath,
                'context_window' => (int)($aiConfig['context_window'] ?? 4096),
                'max_tokens' => (int)($aiConfig['max_tokens'] ?? 1200),
                'temperature' => (float)($aiConfig['temperature'] ?? 0.2)
            ]
        ]);
        break;

    case 'get_ai_config':
        $safeCfg = $aiConfig;
        unset($safeCfg['api_key']);
        $installedOllama = listOllamaModels($activeProvider === 'ollama' ? $activeEndpoint : OLLAMA_URL);
        echo json_encode([
            'success' => true,
            'config' => $safeCfg,
            'presets' => getPresetAiCatalog(),
            'installed_ollama_models' => $installedOllama
        ]);
        break;

    case 'save_ai_config':
        if (!isAdminUserForAiConfig($staffId, $staffRole)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Only hospital administrators can change AI model settings.']);
            exit;
        }
        $saveRes = saveAiConfig($conn, $hospitalId, $input);
        echo json_encode($saveRes);
        break;

    case 'list_available_models':
        $installedOllama = listOllamaModels($activeProvider === 'ollama' ? $activeEndpoint : OLLAMA_URL);
        echo json_encode([
            'success' => true,
            'installed_ollama_models' => $installedOllama,
            'presets' => getPresetAiCatalog()
        ]);
        break;

    case 'test_provider_connection':
        $testCfg = $aiConfig;
        if (!empty($input['provider'])) $testCfg['provider'] = strtolower(trim((string)$input['provider']));
        if (!empty($input['model_name'])) $testCfg['default_model'] = trim((string)$input['model_name']);
        if (!empty($input['ollama_url'])) $testCfg['ollama_url'] = trim((string)$input['ollama_url']);
        if (!empty($input['api_key']) && !preg_match('/^\*+$/', (string)$input['api_key'])) {
            $testCfg['api_key'] = trim((string)$input['api_key']);
        }
        $health = checkProviderHealth($testCfg);
        $modelReady = false;
        if (!empty($health['online'])) {
            if (($testCfg['provider'] ?? 'ollama') === 'ollama') {
                $modelReady = in_array($testCfg['default_model'], $health['models'] ?? [], true);
            } else {
                $modelReady = true;
            }
        }
        echo json_encode(array_merge($health, [
            'success' => !empty($health['online']),
            'model' => $testCfg['default_model'],
            'model_ready' => $modelReady
        ]));
        break;

    case 'start_airllm':
        echo json_encode(launchAirLlmService($pythonEnv, $rootPaths));
        break;

    case 'stop_airllm':
        echo json_encode(stopAirLlmService());
        break;

    case 'start_ollama':
        $res = launchOllamaService($activeProvider === 'ollama' ? $activeEndpoint : OLLAMA_URL);
        echo json_encode(array_merge(['action' => 'start_ollama'], $res));
        break;

    case 'stop_ollama':
        $res = terminateOllamaService();
        echo json_encode(array_merge(['action' => 'stop_ollama'], $res));
        break;

    case 'start_model':
    case 'load_model':
        $targetModel = $input['model'] ?? $activeModel;
        if ($activeProvider === 'airllm') {
            echo json_encode(launchAirLlmService($pythonEnv, $rootPaths));
            break;
        }
        if ($activeProvider === 'openai_api') {
            $h = checkProviderHealth($aiConfig);
            echo json_encode(['success' => !empty($h['online']), 'model' => $targetModel, 'loaded_in_vram' => !empty($h['online']), 'vram_size' => 'Cloud / Remote API', 'error' => $h['error'] ?? null]);
            break;
        }
        $res = warmUpAndLoadModel($targetModel, $activeEndpoint);
        echo json_encode(array_merge(['action' => 'start_model'], $res));
        break;

    case 'unload_model':
        $targetModel = $input['model'] ?? $activeModel;
        if ($activeProvider !== 'ollama') {
            echo json_encode(['success' => true, 'unloaded' => true, 'model' => $targetModel]);
            break;
        }
        $res = unloadModelFromVram($targetModel, $activeEndpoint);
        echo json_encode(array_merge(['action' => 'unload_model'], $res));
        break;

    case 'start_both':
        $targetModel = $input['model'] ?? $activeModel;
        if ($activeProvider === 'airllm') {
            echo json_encode(launchAirLlmService($pythonEnv, $rootPaths));
            break;
        }
        if ($activeProvider === 'openai_api') {
            $h = checkProviderHealth($aiConfig);
            echo json_encode([
                'success' => !empty($h['online']),
                'action' => 'start_both',
                'message' => !empty($h['online']) ? "API 70B Endpoint Ready ($targetModel)!" : ($h['error'] ?? 'API key or endpoint check failed.'),
                'model' => ['model' => $targetModel, 'loaded_in_vram' => !empty($h['online'])]
            ]);
            break;
        }
        $ollamaRes = launchOllamaService($activeEndpoint);
        if (!$ollamaRes['success']) {
            echo json_encode(['success' => false, 'error' => $ollamaRes['error'] ?? 'Failed to start Ollama']);
            break;
        }
        $modelRes = warmUpAndLoadModel($targetModel, $activeEndpoint);
        echo json_encode([
            'success' => true,
            'action' => 'start_both',
            'message' => 'Ollama LLM Engine is Active and Model (' . $targetModel . ') is loaded in GPU VRAM!',
            'ollama' => $ollamaRes,
            'model' => $modelRes
        ]);
        break;

    case 'loss_history':
        $statePath = findExistingPath('ai/python/hms_lora_weights/trainer_state.json', $rootPaths)
            ?: findExistingPath('ai/python/hms_lora_weights/checkpoint-27500/trainer_state.json', $rootPaths);
        $points = [];
        if ($statePath && file_exists($statePath)) {
            $stateData = json_decode(file_get_contents($statePath), true);
            if (!empty($stateData['log_history'])) {
                foreach ($stateData['log_history'] as $entry) {
                    if (isset($entry['loss']) && isset($entry['step'])) {
                        $points[] = [
                            'step' => (int)$entry['step'],
                            'epoch' => round((float)($entry['epoch'] ?? 0), 2),
                            'loss' => round((float)$entry['loss'], 4),
                            'learning_rate' => isset($entry['learning_rate']) ? (float)$entry['learning_rate'] : null,
                            'grad_norm' => isset($entry['grad_norm']) ? round((float)$entry['grad_norm'], 3) : null
                        ];
                    }
                }
            }
        }
        echo json_encode([
            'success' => true,
            'has_real_training' => !empty($points),
            'total_points' => count($points),
            'points' => $points
        ]);
        break;

    case 'get_logs':
        $content = "";
        if (file_exists($logFile)) {
            $lines = file($logFile);
            $lastLines = array_slice($lines, -150);
            $content = implode("", $lastLines);
        } else {
            $content = "=== BHOOMA HMS AI RUNTIME ===\n"
                . "[INFO] Active Provider: $activeProvider | Model: $activeModel\n"
                . "[INFO] Click 'Train on Live DB' to sync live schema & cache, or launch local QLoRA training when ready.\n";
        }
        echo json_encode([
            'success' => true,
            'logs' => $content
        ]);
        break;

    case 'generate_dataset':
        $scriptPath = findExistingPath('ai/python/dataset_generator.py', $rootPaths);
        if (!$scriptPath) {
            echo json_encode(['error' => 'dataset_generator.py not found']);
            exit;
        }
        $targetCount = (int)($input['count'] ?? 10000);
        if ($targetCount < 500) $targetCount = 10000;

        $cmd = "\"$pythonEnv\" \"$scriptPath\" $targetCount 2>&1";
        $output = shell_exec($cmd);
        file_put_contents($logFile, "\n[DATASET GENERATION " . date('Y-m-d H:i:s') . "]\n" . $output . "\n", FILE_APPEND);

        echo json_encode([
            'success' => true,
            'message' => "Clinical & 29-table relational dataset generated (" . number_format($targetCount) . " examples)!",
            'output' => $output
        ]);
        break;

    case 'test_prompt':
        set_time_limit($activeProvider === 'airllm' ? 600 : 120);
        $prompt = trim((string)($input['prompt'] ?? 'Show available beds by ward'));
        if (empty($prompt)) {
            echo json_encode(['error' => 'Empty prompt']);
            exit;
        }

        $hospitalName = $_SESSION['hospital_name'] ?? 'BHOOMA Medicare Hospital';
        $startTime = microtime(true);

        $pipelineResult = runHospitalAiPipeline(
            $conn,
            $hospitalId,
            $hospitalName,
            $staffRole,
            'ai_training_dashboard.php',
            $prompt,
            [],
            [],
            null,
            null
        );

        $latencyMs = round((microtime(true) - $startTime) * 1000);
        $detectedSql = $pipelineResult['sql'] ?? null;
        $detectedAction = !empty($pipelineResult['pending_action']['details'])
            ? json_encode($pipelineResult['pending_action']['details'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
            : null;
        if (!$detectedAction && !empty($pipelineResult['form'])) {
            $detectedAction = json_encode($pipelineResult['form'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }

        echo json_encode([
            'success' => true,
            'prompt' => $prompt,
            'response' => $pipelineResult['response'] ?? 'No response returned.',
            'latency_ms' => $latencyMs,
            'sql' => $detectedSql,
            'results' => $pipelineResult['results'] ?? null,
            'chart' => $pipelineResult['chart'] ?? null,
            'action_json' => $detectedAction,
            'mode' => $pipelineResult['mode'] ?? 'general',
            'model' => $activeModel,
            'provider' => $activeProvider
        ]);
        break;

    case 'start_training':
        $trainScript = findExistingPath('ai/python/fine_tune_local.py', $rootPaths);
        $datasetPath = findExistingPath('ai/python/hms_training_chatml.jsonl', $rootPaths);
        if (!$trainScript || !$datasetPath) {
            echo json_encode(['success' => false, 'error' => 'Training script or clean dataset (hms_training_chatml.jsonl) missing. Generate dataset first.']);
            break;
        }
        if (!file_exists($pythonEnv)) {
            echo json_encode(['success' => false, 'error' => "Python environment not found at $pythonEnv."]);
            break;
        }

        $headerLog = "=================================================================\n"
            . "  BHOOMA HMS AI: LOCAL FINE-TUNING LAUNCHED\n"
            . "  Timestamp : " . date('Y-m-d H:i:s') . "\n"
            . "  Base Model: Qwen/Qwen2.5-3B-Instruct (3 Epochs, SFTTrainer)\n"
            . "  Dataset   : hms_training_chatml.jsonl\n"
            . "=================================================================\n"
            . "[STATUS] TRAINING_IN_PROGRESS\n";
        file_put_contents($logFile, $headerLog);

        $psCmd = 'powershell.exe -ExecutionPolicy Bypass -WindowStyle Hidden -Command "Start-Process -FilePath \'' . $pythonEnv . '\' -ArgumentList \'"' . $trainScript . '"\' -RedirectStandardOutput \'"' . $logFile . '"\' -RedirectStandardError \'"' . $logFile . '.err"\' -WindowStyle Hidden"';
        pclose(popen($psCmd . ' > NUL 2>&1', 'r'));

        echo json_encode([
            'success' => true,
            'message' => 'Local QLoRA/LoRA fine-tuning process launched in background. Watch train_runtime.log for live progress.'
        ]);
        break;

    case 'train_live_db':
        set_time_limit(120);
        $hospitalName = $_SESSION['hospital_name'] ?? 'BHOOMA Medicare Hospital';
        if (function_exists('invalidateSchemaCache')) {
            invalidateSchemaCache();
        }

        $patients = [];
        $patRes = $conn->query("SELECT id, name, surname, father_name, phone, demographics, gender, blood_group, age, emergency_contact_name, emergency_contact_phone, created_at FROM patients WHERE hospital_id = $hospitalId OR hospital_id IS NULL ORDER BY id DESC");
        if ($patRes) while ($p = $patRes->fetch_assoc()) $patients[] = $p;

        $doctors = [];
        $docRes = $conn->query("SELECT d.id, d.name, d.department_id, d.experience, d.degree, d.phone, COALESCE(GROUP_CONCAT(DISTINCT dep.name SEPARATOR ', '), 'General Medicine') AS departments FROM doctors d LEFT JOIN doctor_categories dc ON d.id = dc.doctor_id LEFT JOIN departments dep ON COALESCE(dc.department_id, d.department_id) = dep.id WHERE d.hospital_id = $hospitalId OR d.hospital_id IS NULL GROUP BY d.id");
        if ($docRes) while ($d = $docRes->fetch_assoc()) $doctors[] = $d;

        $departments = [];
        $depRes = $conn->query("SELECT id, name, icon FROM departments WHERE hospital_id = $hospitalId OR hospital_id IS NULL");
        if ($depRes) while ($dp = $depRes->fetch_assoc()) $departments[] = $dp;

        $beds = [];
        $bedRes = $conn->query("SELECT b.id, b.bed_number, b.type, b.wing, b.status, b.patient_id, p.name AS pat_name, p.surname AS pat_surname FROM beds b LEFT JOIN patients p ON b.patient_id = p.id WHERE b.hospital_id = $hospitalId OR b.hospital_id IS NULL");
        if ($bedRes) while ($b = $bedRes->fetch_assoc()) $beds[] = $b;

        $appointments = [];
        $appRes = $conn->query("SELECT a.id, a.patient_id, a.doctor_id, a.type, a.date, a.slot, a.token_number, a.status, a.stage, a.bed_number, p.name AS pat_name, p.surname AS pat_surname, d.name AS doc_name FROM appointments a LEFT JOIN patients p ON a.patient_id = p.id LEFT JOIN doctors d ON a.doctor_id = d.id WHERE a.hospital_id = $hospitalId OR a.hospital_id IS NULL ORDER BY a.id DESC LIMIT 200");
        if ($appRes) while ($a = $appRes->fetch_assoc()) $appointments[] = $a;

        $diagnoses = [];
        $dgRes = $conn->query("SELECT dg.id, dg.appointment_id, dg.description, a.patient_id FROM diagnoses dg JOIN appointments a ON dg.appointment_id = a.id WHERE a.hospital_id = $hospitalId OR a.hospital_id IS NULL ORDER BY dg.id DESC LIMIT 200");
        if ($dgRes) while ($dg = $dgRes->fetch_assoc()) $diagnoses[] = $dg;

        $prescriptions = [];
        $prRes = $conn->query("SELECT pr.id, pr.appointment_id, pr.medicine_name, pr.dosage, pr.frequency, pr.duration, a.patient_id FROM prescriptions pr JOIN appointments a ON pr.appointment_id = a.id WHERE a.hospital_id = $hospitalId OR a.hospital_id IS NULL ORDER BY pr.id DESC LIMIT 200");
        if ($prRes) while ($pr = $prRes->fetch_assoc()) $prescriptions[] = $pr;

        $staff = [];
        $stfRes = $conn->query("SELECT s.id, s.staff_code, s.first_name, s.last_name, s.role, s.department, s.shift, s.status, sa.status AS attendance_status, sa.check_in_time FROM staff s LEFT JOIN staff_attendance sa ON s.id = sa.staff_id AND sa.date = CURDATE() WHERE s.hospital_id = $hospitalId OR s.hospital_id IS NULL");
        if ($stfRes) while ($s = $stfRes->fetch_assoc()) $staff[] = $s;

        $files = [];
        $fRes = $conn->query("SELECT pf.id, pf.patient_id, pf.file_name, pf.category, pf.mime_type, pf.file_size, pf.created_at, p.name AS pat_name, p.surname AS pat_surname FROM patient_files pf LEFT JOIN patients p ON pf.patient_id = p.id WHERE p.hospital_id = $hospitalId OR p.hospital_id IS NULL ORDER BY pf.id DESC");
        if ($fRes) while ($f = $fRes->fetch_assoc()) $files[] = $f;

        $imagesCount = 0;
        $imRes = @$conn->query("SELECT COUNT(*) FROM images i JOIN patients p ON i.patient_id = p.id WHERE p.hospital_id = $hospitalId");
        if ($imRes && $imr = $imRes->fetch_row()) $imagesCount = (int)$imr[0];

        $charges = [];
        $chgRes = $conn->query("SELECT id, charge_type, charge_name, amount, is_active FROM consultation_charges WHERE hospital_id = $hospitalId OR hospital_id IS NULL");
        if ($chgRes) while ($c = $chgRes->fetch_assoc()) $charges[] = $c;

        $onlineConsults = [];
        $onlRes = $conn->query("SELECT oc.id, oc.patient_id, oc.doctor_id, oc.status, oc.consultation_fee, oc.fee_status, oc.started_at, p.name AS pat_name, p.surname AS pat_surname, d.name AS doc_name FROM online_consultations oc LEFT JOIN patients p ON oc.patient_id = p.id LEFT JOIN doctors d ON oc.doctor_id = d.id WHERE oc.hospital_id = $hospitalId OR oc.hospital_id IS NULL");
        if ($onlRes) while ($oc = $onlRes->fetch_assoc()) $onlineConsults[] = $oc;

        $observations = [];
        $obsRes = $conn->query("SELECT bo.id, bo.bed_number, bo.patient_id, bo.vital_pulse, bo.vital_bp, bo.vital_spo2, bo.vital_temp, bo.vital_resp, bo.notes, bo.observed_at, bo.recorded_by_name FROM bed_observations bo WHERE bo.hospital_id = $hospitalId OR bo.hospital_id IS NULL ORDER BY bo.id DESC LIMIT 200");
        if ($obsRes) while ($ob = $obsRes->fetch_assoc()) $observations[] = $ob;

        $filesByPatient = [];
        foreach ($files as $f) $filesByPatient[$f['patient_id']][] = $f;
        $vitalsByPatient = [];
        foreach ($observations as $ob) $vitalsByPatient[$ob['patient_id']][] = $ob;
        $diagByPatient = [];
        foreach ($diagnoses as $dg) $diagByPatient[$dg['patient_id']][] = $dg['description'];
        $prescByPatient = [];
        foreach ($prescriptions as $pr) $prescByPatient[$pr['patient_id']][] = $pr;
        $bedByPatient = [];
        foreach ($beds as $b) {
            if (!empty($b['patient_id'])) $bedByPatient[$b['patient_id']] = $b;
        }

        $trainingPairs = [];
        foreach ($patients as $p) {
            $fullName = trim($p['name'] . ' ' . ($p['surname'] ?? ''));
            $pid = $p['id'];
            $admittedBed = $bedByPatient[$pid] ?? null;
            $bedInfo = $admittedBed ? "Currently Admitted in Bed {$admittedBed['bed_number']} ({$admittedBed['type']}, {$admittedBed['wing']})" : "Outpatient (Not admitted)";
            $patFiles = $filesByPatient[$pid] ?? [];
            $patDiags = $diagByPatient[$pid] ?? [];
            $patPresc = $prescByPatient[$pid] ?? [];

            $patientAnswer = "Here are the clinical records for **$fullName** (MRN: `$pid`):\n"
                . "• **Demographics:** " . ($p['gender'] ?: 'Not specified') . ", " . ($p['age'] ?: 'N/A') . " years, Blood Group: " . ($p['blood_group'] ?: 'N/A') . "\n"
                . "• **Contact:** Phone: " . ($p['phone'] ?: 'N/A') . "\n"
                . "• **Admission Status:** $bedInfo\n"
                . "• **Diagnoses:** " . (!empty($patDiags) ? implode('; ', $patDiags) : 'None recorded') . "\n"
                . "• **Prescriptions:** " . count($patPresc) . " medication(s) | **Files:** " . count($patFiles) . " file(s)";

            $trainingPairs[] = ['messages' => [['role' => 'user', 'content' => "find patient $fullName"], ['role' => 'assistant', 'content' => $patientAnswer]]];
            $trainingPairs[] = ['messages' => [['role' => 'user', 'content' => "full info of $pid"], ['role' => 'assistant', 'content' => $patientAnswer]]];
        }

        $availBeds = array_filter($beds, fn($b) => strtolower($b['status']) === 'available');
        $liveSchemaInfo = getLiveSchemaAndRelationsArray($conn, $hospitalId);

        $masterSchemaFile = __DIR__ . '/../ai/python/hms_master_schema.json';
        if (is_dir(dirname($masterSchemaFile))) {
            $exportPayload = [
                'tables' => [],
                'relationships' => $liveSchemaInfo['relationships'],
                'db_foreign_keys' => $liveSchemaInfo['db_foreign_keys'],
                'multi_tenant_column' => 'hospital_id'
            ];
            foreach ($liveSchemaInfo['tables'] as $tName => $tMeta) {
                $exportPayload['tables'][$tName] = [
                    'columns' => array_map(fn($c) => $c['field'], $tMeta['columns']),
                    'primary_keys' => $tMeta['primary_keys'],
                    'row_count' => $tMeta['row_count']
                ];
            }
            @file_put_contents($masterSchemaFile, json_encode($exportPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        $cachePath = __DIR__ . '/../ai/live_database_cache.json';
        $cacheData = [
            'hospital_id' => $hospitalId,
            'hospital_name' => $hospitalName,
            'last_trained_at' => date('Y-m-d H:i:s'),
            'counts' => [
                'tables' => $liveSchemaInfo['table_count'],
                'patients' => count($patients),
                'doctors' => count($doctors),
                'departments' => count($departments),
                'beds' => count($beds),
                'appointments' => count($appointments),
                'diagnoses' => count($diagnoses),
                'prescriptions' => count($prescriptions),
                'staff' => count($staff),
                'patient_files' => count($files),
                'images' => $imagesCount,
                'consultation_charges' => count($charges),
                'online_consultations' => count($onlineConsults),
                'bed_observations' => count($observations),
                'training_pairs' => count($trainingPairs)
            ],
            'patients_index' => array_map(fn($p) => ['id' => $p['id'], 'name' => $p['name'], 'surname' => $p['surname'] ?? '', 'phone' => $p['phone'] ?? ''], $patients),
            'doctors_index' => array_map(fn($d) => ['id' => $d['id'], 'name' => $d['name'], 'degree' => $d['degree'] ?? '', 'departments' => $d['departments'] ?? ''], $doctors)
        ];
        file_put_contents($cachePath, json_encode($cacheData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $datasetDir = __DIR__ . '/../ai/python';
        if (!is_dir($datasetDir)) @mkdir($datasetDir, 0777, true);
        $jsonlPath = $datasetDir . '/live_hospital_dataset.jsonl';
        $jsonlHandle = fopen($jsonlPath, 'w');
        if ($jsonlHandle) {
            foreach ($trainingPairs as $pair) {
                fwrite($jsonlHandle, json_encode($pair, JSON_UNESCAPED_UNICODE) . "\n");
            }
            fclose($jsonlHandle);
        }

        // Refresh RAG cache if available
        $ragCache = __DIR__ . '/../ai/rag_embeddings_cache.json';
        if (file_exists($ragCache)) @unlink($ragCache);

        $trainLogEntry = "\n=================================================================\n"
            . "  BHOOMA HMS AI: LIVE DATABASE & SCHEMA SYNCHRONIZATION\n"
            . "  Timestamp   : " . date('Y-m-d H:i:s') . "\n"
            . "  Hospital    : $hospitalName (ID: $hospitalId) | Tables: {$liveSchemaInfo['table_count']}\n"
            . "  Active Model: $activeProvider / $activeModel\n"
            . "  Records     : " . count($patients) . " patients, " . count($doctors) . " doctors, " . count($beds) . " beds (" . count($availBeds) . " vacant)\n"
            . "  Dataset     : " . count($trainingPairs) . " live ChatML Q&A pairs compiled\n"
            . "=================================================================\n";
        file_put_contents($logFile, $trainLogEntry, FILE_APPEND);

        if ($activeProvider === 'ollama' && $activeModel === 'hms-ai:latest') {
            $ollamaCheck = checkOllamaOnline($activeEndpoint);
            if ($ollamaCheck['online']) {
                $modelfile = findExistingPath('ai/python/Modelfile', $rootPaths);
                if ($modelfile && file_exists($modelfile)) {
                    $exe = getOllamaExecutable();
                    $dir = dirname($modelfile);
                    @shell_exec('cd /d "' . $dir . '" && "' . $exe . '" create hms-ai:latest -f "' . $modelfile . '" 2>&1');
                }
                warmUpAndLoadModel('hms-ai:latest', $activeEndpoint);
            }
        }

        echo json_encode([
            'success' => true,
            'message' => "AI Knowledge & Schema synchronized across all {$liveSchemaInfo['table_count']} hospital tables!",
            'synced' => $cacheData['counts'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        break;

    case 'live_db_status':
        $cachePath = __DIR__ . '/../ai/live_database_cache.json';
        if (file_exists($cachePath)) {
            $data = json_decode(file_get_contents($cachePath), true);
            echo json_encode(['success' => true, 'cached' => true, 'data' => $data]);
        } else {
            echo json_encode(['success' => true, 'cached' => false, 'message' => 'Live database training has not been executed yet.']);
        }
        break;

    case 'analyze_patient_file':
        $fileId = (int)($input['file_id'] ?? 0);
        $question = trim((string)($input['question'] ?? 'Analyze this medical file, extract key findings, and highlight any abnormal clinical values.'));
        if ($fileId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Valid file_id is required.']);
            exit;
        }
        if (function_exists('analyzePatientFileWithAi')) {
            $res = analyzePatientFileWithAi($conn, $hospitalId, $fileId, $question, $aiConfig);
            echo json_encode($res);
        } else {
            echo json_encode(['success' => false, 'error' => 'Vision clinical analyzer module not loaded.']);
        }
        break;

    case 'scan_vitals_risk':
        if (function_exists('scanHospitalVitalsRisk')) {
            $scan = scanHospitalVitalsRisk($conn, $hospitalId);
            echo json_encode(['success' => true, 'alerts' => $scan['alerts'], 'summary' => $scan['summary']]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Clinical risk scanner not loaded.']);
        }
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
