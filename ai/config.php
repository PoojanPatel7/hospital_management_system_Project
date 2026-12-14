<?php
// ai/config.php
define('OLLAMA_URL', 'http://localhost:11434');
define('AIRLLM_URL', 'http://127.0.0.1:11435');
define('DEFAULT_PROVIDER', 'ollama');
define('DEFAULT_MODEL', 'hms-ai:latest');
define('FALLBACK_MODEL', 'qwen2.5:3b');
define('EMBED_MODEL', 'nomic-embed-text');
define('MAX_TOKENS', 1200);
define('TEMPERATURE', 0.2);
define('CONTEXT_WINDOW', 4096);
define('RATE_LIMIT', 30); // 30 requests/min
define('ACTION_EXPIRY_MINUTES', 5);

function getDefaultAiConfig() {
    return [
        'provider' => DEFAULT_PROVIDER,
        'ollama_url' => OLLAMA_URL,
        'default_model' => DEFAULT_MODEL,
        'medical_model' => '',
        'api_key' => '',
        'has_api_key' => false,
        'hybrid_privacy_mode' => true,
        'max_tokens' => MAX_TOKENS,
        'temperature' => TEMPERATURE,
        'context_window' => CONTEXT_WINDOW,
        'rate_limit' => RATE_LIMIT,
        'action_expiry_minutes' => ACTION_EXPIRY_MINUTES,
        'enabled' => true
    ];
}

function getPresetAiCatalog() {
    return [
        'ollama' => [
            ['id' => 'hms-ai:latest', 'label' => 'hms-ai:latest (BHOOMA System Model)', 'note' => 'Current local Ollama model'],
            ['id' => 'qwen3:4b', 'label' => 'qwen3:4b (~2.5 GB, Fast SQL/Chat)', 'note' => 'Recommended fast 4B on RTX 4060'],
            ['id' => 'qwen2.5-coder:7b', 'label' => 'qwen2.5-coder:7b (~4.7 GB, Best Local SQL)', 'note' => 'Top local SQL accuracy on 8GB VRAM'],
            ['id' => 'qwen3:8b', 'label' => 'qwen3:8b (~5.2 GB, Strong Reasoning)', 'note' => 'Use num_ctx 4096 on 8GB VRAM'],
            ['id' => 'qwen2.5:7b', 'label' => 'qwen2.5:7b (~4.7 GB, General 7B)', 'note' => 'Strong balanced local model'],
            ['id' => 'llama3.1:8b', 'label' => 'llama3.1:8b (~4.9 GB, Tool Calling)', 'note' => 'Strong multilingual & tools'],
            ['id' => 'qwen2.5:3b', 'label' => 'qwen2.5:3b (~1.8 GB, Lightweight)', 'note' => 'Fast fallback'],
        ],
        'medical' => [
            ['id' => '', 'label' => 'Same as Primary Model', 'note' => 'Single-model mode'],
            ['id' => 'medgemma1.5:4b', 'label' => 'medgemma1.5:4b (~3.3 GB, Medical + Vision)', 'note' => 'Clinical triage & lab/scan vision'],
            ['id' => 'medgemma:4b', 'label' => 'medgemma:4b (~3.3 GB, Medical + Vision)', 'note' => 'Google MedGemma 4B multimodal'],
            ['id' => 'qwen3:8b', 'label' => 'qwen3:8b (~5.2 GB, Clinical Reasoning)', 'note' => 'Deep reasoning medical synthesis'],
        ],
        'openai_api' => [
            ['id' => 'llama-3.3-70b-versatile', 'label' => 'llama-3.3-70b-versatile (Groq Fast 70B)', 'note' => 'Real-time 70B via Groq API'],
            ['id' => 'meta-llama/Llama-3.3-70B-Instruct-Turbo', 'label' => 'Llama-3.3-70B-Instruct-Turbo (Together)', 'note' => '70B via Together AI'],
            ['id' => 'qwen/qwen-2.5-72b-instruct', 'label' => 'qwen-2.5-72b-instruct (OpenRouter)', 'note' => '72B via OpenRouter'],
            ['id' => 'deepseek/deepseek-r1-distill-llama-70b', 'label' => 'deepseek-r1-distill-llama-70b', 'note' => '70B reasoning API'],
        ],
        'airllm' => [
            ['id' => 'meta-llama/Llama-3.3-70B-Instruct', 'label' => 'Llama-3.3-70B-Instruct (Local 4-bit SSD)', 'note' => 'Requires D:\\huggingface + 135GB+ & ~1-5m/reply'],
            ['id' => 'Qwen/Qwen2.5-72B-Instruct', 'label' => 'Qwen2.5-72B-Instruct (Local 4-bit SSD)', 'note' => 'Requires D:\\huggingface + 140GB+ & ~1-5m/reply'],
            ['id' => 'Qwen/Qwen2.5-14B-Instruct', 'label' => 'Qwen2.5-14B-Instruct (Local 4-bit SSD)', 'note' => 'Lighter AirLLM test model'],
        ]
    ];
}

function loadAiConfig($conn, $hospitalId) {
    $config = getDefaultAiConfig();
    if (!$conn || !($conn instanceof mysqli)) {
        return $config;
    }

    $hospitalId = (int)$hospitalId;
    try {
        // Query resiliently whether extended columns exist or not
        $cols = [];
        $colRes = @$conn->query("SHOW COLUMNS FROM ai_config");
        if ($colRes) {
            while ($c = $colRes->fetch_assoc()) {
                $cols[] = $c['Field'];
            }
        }
        $selectCols = ['model_name', 'ollama_url', 'max_tokens', 'temperature', 'context_window', 'rate_limit_per_minute', 'enabled'];
        foreach (['provider', 'medical_model', 'api_key', 'hybrid_privacy_mode'] as $ext) {
            if (in_array($ext, $cols, true)) {
                $selectCols[] = $ext;
            }
        }

        $stmt = $conn->prepare("SELECT " . implode(', ', $selectCols) . " FROM ai_config WHERE hospital_id = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("i", $hospitalId);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                if (!empty($row['provider']) && in_array(strtolower(trim($row['provider'])), ['ollama', 'openai_api', 'airllm'], true)) {
                    $config['provider'] = strtolower(trim($row['provider']));
                }
                if (!empty($row['model_name'])) {
                    $config['default_model'] = trim($row['model_name']);
                }
                if (isset($row['medical_model']) && trim((string)$row['medical_model']) !== '') {
                    $config['medical_model'] = trim($row['medical_model']);
                }
                if (!empty($row['ollama_url'])) {
                    $config['ollama_url'] = trim($row['ollama_url']);
                } elseif ($config['provider'] === 'airllm') {
                    $config['ollama_url'] = AIRLLM_URL;
                }
                if (!empty($row['api_key'])) {
                    $config['api_key'] = trim($row['api_key']);
                    $config['has_api_key'] = true;
                }
                if (isset($row['hybrid_privacy_mode'])) {
                    $config['hybrid_privacy_mode'] = (bool)$row['hybrid_privacy_mode'];
                }
                if ((int)$row['max_tokens'] >= 256) {
                    $config['max_tokens'] = (int)$row['max_tokens'];
                }
                if (isset($row['temperature']) && (float)$row['temperature'] >= 0) {
                    $config['temperature'] = (float)$row['temperature'];
                }
                if ((int)$row['context_window'] >= 1024) {
                    $config['context_window'] = (int)$row['context_window'];
                }
                if ((int)$row['rate_limit_per_minute'] > 0) {
                    $config['rate_limit'] = (int)$row['rate_limit_per_minute'];
                }
                if (isset($row['enabled'])) {
                    $config['enabled'] = (bool)$row['enabled'];
                }
            }
            $stmt->close();
        }
    } catch (Throwable $e) {
        // Fallback to defaults on error
    }

    return $config;
}

function saveAiConfig($conn, $hospitalId, $input) {
    if (!$conn || !($conn instanceof mysqli)) {
        return ['success' => false, 'error' => 'Database connection unavailable.'];
    }
    $hospitalId = (int)$hospitalId;
    if ($hospitalId <= 0) {
        return ['success' => false, 'error' => 'Invalid hospital ID.'];
    }

    $current = loadAiConfig($conn, $hospitalId);

    $provider = strtolower(trim((string)($input['provider'] ?? $current['provider'])));
    if (!in_array($provider, ['ollama', 'openai_api', 'airllm'], true)) {
        $provider = 'ollama';
    }

    $modelName = trim((string)($input['model_name'] ?? $input['default_model'] ?? $current['default_model']));
    if ($modelName === '') {
        $modelName = DEFAULT_MODEL;
    }

    $medicalModel = trim((string)($input['medical_model'] ?? $current['medical_model']));
    if (strtolower($medicalModel) === 'same' || $medicalModel === $modelName) {
        $medicalModel = '';
    }

    $defaultEndpoint = $provider === 'airllm' ? AIRLLM_URL : ($provider === 'openai_api' ? 'https://api.groq.com/openai/v1' : OLLAMA_URL);
    $endpointUrl = trim((string)($input['ollama_url'] ?? $input['endpoint_url'] ?? ''));
    if ($endpointUrl === '') {
        $endpointUrl = $defaultEndpoint;
    }
    if (!preg_match('#^https?://#i', $endpointUrl)) {
        return ['success' => false, 'error' => 'Endpoint URL must start with http:// or https://'];
    }

    $rawKey = isset($input['api_key']) ? trim((string)$input['api_key']) : null;
    $clearKey = !empty($input['clear_api_key']);
    if ($clearKey) {
        $apiKey = '';
    } elseif ($rawKey !== null && $rawKey !== '' && !preg_match('/^\*+$/', $rawKey)) {
        $apiKey = $rawKey;
    } else {
        $apiKey = $current['api_key'];
    }

    $maxTokens = max(256, min(8192, (int)($input['max_tokens'] ?? $current['max_tokens'])));
    $temperature = max(0.0, min(1.5, (float)($input['temperature'] ?? $current['temperature'])));
    $contextWindow = max(1024, min(131072, (int)($input['context_window'] ?? $current['context_window'])));
    $rateLimit = max(5, min(300, (int)($input['rate_limit'] ?? $current['rate_limit'])));
    $hybridPrivacy = isset($input['hybrid_privacy_mode']) ? ((int)(bool)$input['hybrid_privacy_mode']) : (int)$current['hybrid_privacy_mode'];
    $enabled = isset($input['enabled']) ? ((int)(bool)$input['enabled']) : (int)$current['enabled'];

    $sql = "INSERT INTO ai_config (hospital_id, enabled, provider, model_name, medical_model, ollama_url, api_key, hybrid_privacy_mode, max_tokens, temperature, context_window, rate_limit_per_minute)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                enabled = VALUES(enabled),
                provider = VALUES(provider),
                model_name = VALUES(model_name),
                medical_model = VALUES(medical_model),
                ollama_url = VALUES(ollama_url),
                api_key = VALUES(api_key),
                hybrid_privacy_mode = VALUES(hybrid_privacy_mode),
                max_tokens = VALUES(max_tokens),
                temperature = VALUES(temperature),
                context_window = VALUES(context_window),
                rate_limit_per_minute = VALUES(rate_limit_per_minute)";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return ['success' => false, 'error' => 'Failed to prepare ai_config update: ' . $conn->error];
    }

    $medParam = $medicalModel !== '' ? $medicalModel : null;
    $keyParam = $apiKey !== '' ? $apiKey : null;
    $stmt->bind_param(
        "iisssssiidii",
        $hospitalId,
        $enabled,
        $provider,
        $modelName,
        $medParam,
        $endpointUrl,
        $keyParam,
        $hybridPrivacy,
        $maxTokens,
        $temperature,
        $contextWindow,
        $rateLimit
    );

    $ok = $stmt->execute();
    $err = $stmt->error;
    $stmt->close();

    if (!$ok) {
        return ['success' => false, 'error' => 'Failed saving configuration: ' . $err];
    }

    $updated = loadAiConfig($conn, $hospitalId);
    unset($updated['api_key']);
    return ['success' => true, 'config' => $updated];
}
