<?php
// ai/ollama_client.php
// Unified Multi-Provider LLM Client (Local/Remote Ollama, OpenAI-Compatible 70B API, AirLLM Local 70B)

function getOllamaBaseUrl($overrideUrl = null) {
    if (!empty($overrideUrl)) {
        return rtrim($overrideUrl, '/');
    }
    return defined('OLLAMA_URL') ? rtrim(OLLAMA_URL, '/') : 'http://localhost:11434';
}

function normalizeOpenAiEndpoint($baseUrl, $path = 'chat/completions') {
    $base = rtrim(trim((string)$baseUrl), '/');
    if ($base === '') {
        $base = 'https://api.openai.com/v1';
    }
    $path = ltrim($path, '/');
    if (preg_match('#/' . preg_quote($path, '#') . '$#i', $base)) {
        return $base;
    }
    if (preg_match('#/v\d+(?:alpha|beta)?(?:/openai)?$#i', $base) || preg_match('#/openai/v\d+$#i', $base)) {
        return $base . '/' . $path;
    }
    return $base . '/v1/' . $path;
}

function prepareProviderMessages($messages, $systemPrompt, $provider = 'ollama') {
    $hasSystem = false;
    foreach ($messages as $msg) {
        if (($msg['role'] ?? '') === 'system') {
            $hasSystem = true;
            break;
        }
    }
    if (!$hasSystem && !empty($systemPrompt)) {
        array_unshift($messages, ['role' => 'system', 'content' => $systemPrompt]);
    }

    if ($provider !== 'openai_api') {
        return $messages;
    }

    // Translate Ollama-style 'images' array into OpenAI multimodal content blocks
    $formatted = [];
    foreach ($messages as $msg) {
        if (!empty($msg['images']) && is_array($msg['images'])) {
            $parts = [['type' => 'text', 'text' => (string)($msg['content'] ?? '')]];
            foreach ($msg['images'] as $imgB64) {
                $mime = 'image/jpeg';
                if (str_starts_with((string)$imgB64, 'data:')) {
                    $url = $imgB64;
                } else {
                    $url = "data:$mime;base64,$imgB64";
                }
                $parts[] = ['type' => 'image_url', 'image_url' => ['url' => $url]];
            }
            $formatted[] = ['role' => $msg['role'], 'content' => $parts];
        } else {
            $formatted[] = ['role' => $msg['role'], 'content' => (string)($msg['content'] ?? '')];
        }
    }
    return $formatted;
}

function normalizeToolCalls($rawToolCalls) {
    if (empty($rawToolCalls) || !is_array($rawToolCalls)) {
        return [];
    }
    $normalized = [];
    foreach ($rawToolCalls as $tc) {
        $fn = $tc['function'] ?? [];
        $name = $fn['name'] ?? '';
        $args = $fn['arguments'] ?? [];
        if (is_string($args)) {
            $decoded = json_decode($args, true);
            $args = is_array($decoded) ? $decoded : [];
        }
        if ($name !== '') {
            $normalized[] = [
                'function' => [
                    'name' => $name,
                    'arguments' => is_array($args) ? $args : []
                ]
            ];
        }
    }
    return $normalized;
}

function resolveBestAvailableModel($preferredModel = null, $ollamaUrl = null) {
    $preferred = $preferredModel ?: (defined('DEFAULT_MODEL') ? DEFAULT_MODEL : 'hms-ai:latest');
    $models = listOllamaModels($ollamaUrl);
    if (empty($models)) {
        return $preferred;
    }
    if (in_array($preferred, $models, true)) {
        return $preferred;
    }
    $fallback = defined('FALLBACK_MODEL') ? FALLBACK_MODEL : 'qwen2.5:3b';
    if (in_array('hms-ai:latest', $models, true)) {
        return 'hms-ai:latest';
    }
    if (in_array($fallback, $models, true)) {
        return $fallback;
    }
    return $models[0];
}

function llmChat($config, $messages, $systemPrompt = '', $options = [], $modelOverride = null) {
    $provider = strtolower((string)($config['provider'] ?? 'ollama'));
    $model = $modelOverride ?: ($config['default_model'] ?? (defined('DEFAULT_MODEL') ? DEFAULT_MODEL : 'hms-ai:latest'));
    $endpoint = rtrim((string)($config['ollama_url'] ?? getOllamaBaseUrl()), '/');
    $temperature = isset($options['temperature']) ? (float)$options['temperature'] : (float)($config['temperature'] ?? 0.2);
    $numCtx = isset($options['num_ctx']) ? (int)$options['num_ctx'] : (int)($config['context_window'] ?? 4096);
    $numPredict = isset($options['num_predict']) ? (int)$options['num_predict'] : (int)($config['max_tokens'] ?? 1200);

    $preparedMsgs = prepareProviderMessages($messages, $systemPrompt, $provider);

    if ($provider === 'openai_api') {
        $apiKey = trim((string)($config['api_key'] ?? ''));
        if ($apiKey === '') {
            return ['error' => 'API key is missing for OpenAI-compatible 70B provider. Configure it in AI Model Switcher.'];
        }
        $url = normalizeOpenAiEndpoint($endpoint, 'chat/completions');
        $payload = [
            'model' => $model,
            'messages' => $preparedMsgs,
            'stream' => false,
            'temperature' => $temperature,
            'max_tokens' => $numPredict
        ];
        if (!empty($options['format']) && is_array($options['format'])) {
            $payload['response_format'] = ['type' => 'json_object'];
        }
        if (!empty($options['tools']) && is_array($options['tools'])) {
            $payload['tools'] = $options['tools'];
            $payload['tool_choice'] = 'auto';
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error) return ['error' => $error];
        $decoded = json_decode((string)$response, true);
        if ($httpCode >= 400) {
            return ['error' => $decoded['error']['message'] ?? $decoded['error'] ?? ("HTTP $httpCode from OpenAI-compatible API")];
        }
        $msg = $decoded['choices'][0]['message'] ?? [];
        return [
            'message' => [
                'role' => $msg['role'] ?? 'assistant',
                'content' => (string)($msg['content'] ?? ''),
                'tool_calls' => normalizeToolCalls($msg['tool_calls'] ?? [])
            ]
        ];
    }

    if ($provider === 'airllm') {
        $airUrl = ($endpoint !== '' ? $endpoint : (defined('AIRLLM_URL') ? AIRLLM_URL : 'http://127.0.0.1:11435')) . '/v1/chat';
        $payload = [
            'model' => $model,
            'messages' => $preparedMsgs,
            'max_new_tokens' => min($numPredict, 1024),
            'max_length' => min($numCtx, 4096),
            'temperature' => $temperature,
            'stream' => false
        ];
        $ch = curl_init($airUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 600);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($error) return ['error' => 'AirLLM bridge error: ' . $error];
        $decoded = json_decode((string)$response, true);
        if ($httpCode >= 400) {
            return ['error' => $decoded['error'] ?? ("HTTP $httpCode from AirLLM bridge")];
        }
        return [
            'message' => [
                'role' => 'assistant',
                'content' => (string)($decoded['message']['content'] ?? $decoded['content'] ?? ''),
                'tool_calls' => []
            ]
        ];
    }

    // Default: Native Ollama /api/chat
    $url = getOllamaBaseUrl($endpoint) . '/api/chat';
    $data = [
        'model' => $model,
        'messages' => $preparedMsgs,
        'stream' => false,
        'keep_alive' => -1,
        'options' => [
            'temperature' => $temperature,
            'num_ctx' => $numCtx,
            'num_predict' => $numPredict
        ]
    ];
    if (isset($options['think'])) {
        $data['think'] = (bool)$options['think'];
    } elseif (stripos($model, 'qwen3') !== false) {
        $data['think'] = false;
    }
    if (!empty($options['format'])) {
        $data['format'] = $options['format'];
    }
    if (!empty($options['tools']) && is_array($options['tools'])) {
        $data['tools'] = $options['tools'];
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error) return ['error' => $error];
    $decoded = json_decode((string)$response, true);
    if ($httpCode >= 400) {
        return ['error' => $decoded['error'] ?? ("HTTP $httpCode from Ollama")];
    }
    if (isset($decoded['message']['tool_calls'])) {
        $decoded['message']['tool_calls'] = normalizeToolCalls($decoded['message']['tool_calls']);
    }
    return $decoded ?: ['error' => 'Empty response from Ollama'];
}

function llmChatStream($config, $messages, $systemPrompt = '', $callback = null, $options = [], $modelOverride = null) {
    $provider = strtolower((string)($config['provider'] ?? 'ollama'));
    $model = $modelOverride ?: ($config['default_model'] ?? (defined('DEFAULT_MODEL') ? DEFAULT_MODEL : 'hms-ai:latest'));
    $endpoint = rtrim((string)($config['ollama_url'] ?? getOllamaBaseUrl()), '/');
    $temperature = isset($options['temperature']) ? (float)$options['temperature'] : (float)($config['temperature'] ?? 0.2);
    $numCtx = isset($options['num_ctx']) ? (int)$options['num_ctx'] : (int)($config['context_window'] ?? 4096);
    $numPredict = isset($options['num_predict']) ? (int)$options['num_predict'] : (int)($config['max_tokens'] ?? 1200);

    $preparedMsgs = prepareProviderMessages($messages, $systemPrompt, $provider);
    $accumulated = '';

    if ($provider === 'openai_api') {
        $apiKey = trim((string)($config['api_key'] ?? ''));
        if ($apiKey === '') {
            return ['error' => 'API key is missing for OpenAI-compatible 70B provider.'];
        }
        $url = normalizeOpenAiEndpoint($endpoint, 'chat/completions');
        $payload = [
            'model' => $model,
            'messages' => $preparedMsgs,
            'stream' => true,
            'temperature' => $temperature,
            'max_tokens' => $numPredict
        ];
        $lineBuffer = '';
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ]);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use ($callback, &$lineBuffer, &$accumulated) {
            $lineBuffer .= $chunk;
            $lines = explode("\n", $lineBuffer);
            $lineBuffer = array_pop($lines);
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || !str_starts_with($trimmed, 'data:')) continue;
                $payloadStr = trim(substr($trimmed, 5));
                if ($payloadStr === '' || $payloadStr === '[DONE]') continue;
                $decoded = json_decode($payloadStr, true);
                $delta = $decoded['choices'][0]['delta']['content'] ?? '';
                if ($delta !== '') {
                    $accumulated .= $delta;
                    if (is_callable($callback)) $callback($delta);
                }
            }
            return strlen($chunk);
        });
        curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($error) return ['error' => $error];
        if ($httpCode >= 400 && $accumulated === '') return ['error' => "HTTP $httpCode from API provider"];
        return ['ok' => true, 'content' => $accumulated];
    }

    if ($provider === 'airllm') {
        $airUrl = ($endpoint !== '' ? $endpoint : (defined('AIRLLM_URL') ? AIRLLM_URL : 'http://127.0.0.1:11435')) . '/v1/chat/stream';
        $payload = [
            'model' => $model,
            'messages' => $preparedMsgs,
            'max_new_tokens' => min($numPredict, 1024),
            'max_length' => min($numCtx, 4096),
            'temperature' => $temperature,
            'stream' => true
        ];
        $lineBuffer = '';
        $ch = curl_init($airUrl);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 600);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use ($callback, &$lineBuffer, &$accumulated) {
            $lineBuffer .= $chunk;
            $lines = explode("\n", $lineBuffer);
            $lineBuffer = array_pop($lines);
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed === '') continue;
                if (str_starts_with($trimmed, 'data:')) $trimmed = trim(substr($trimmed, 5));
                if ($trimmed === '' || $trimmed === '[DONE]') continue;
                $decoded = json_decode($trimmed, true);
                $delta = $decoded['content'] ?? ($decoded['message']['content'] ?? '');
                if ($delta !== '') {
                    $accumulated .= $delta;
                    if (is_callable($callback)) $callback($delta);
                }
            }
            return strlen($chunk);
        });
        curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($error) return ['error' => 'AirLLM bridge error: ' . $error];
        if ($httpCode >= 400 && $accumulated === '') return ['error' => "HTTP $httpCode from AirLLM bridge"];
        return ['ok' => true, 'content' => $accumulated];
    }

    // Default: Ollama streaming
    $url = getOllamaBaseUrl($endpoint) . '/api/chat';
    $data = [
        'model' => $model,
        'messages' => $preparedMsgs,
        'stream' => true,
        'keep_alive' => -1,
        'options' => [
            'temperature' => $temperature,
            'num_ctx' => $numCtx,
            'num_predict' => $numPredict
        ]
    ];
    if (isset($options['think'])) {
        $data['think'] = (bool)$options['think'];
    } elseif (stripos($model, 'qwen3') !== false) {
        $data['think'] = false;
    }

    $lineBuffer = '';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use ($callback, &$lineBuffer, &$accumulated) {
        $lineBuffer .= $chunk;
        $lines = explode("\n", $lineBuffer);
        $lineBuffer = array_pop($lines);
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') continue;
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded) && isset($decoded['message']['content']) && $decoded['message']['content'] !== '') {
                $accumulated .= $decoded['message']['content'];
                if (is_callable($callback)) $callback($decoded['message']['content']);
            }
        }
        return strlen($chunk);
    });

    curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $remaining = trim($lineBuffer);
    if ($remaining !== '') {
        $decoded = json_decode($remaining, true);
        if (is_array($decoded) && isset($decoded['message']['content']) && $decoded['message']['content'] !== '') {
            $accumulated .= $decoded['message']['content'];
            if (is_callable($callback)) $callback($decoded['message']['content']);
        }
    }

    if ($error) return ['error' => $error];
    if ($httpCode >= 400 && $accumulated === '') return ['error' => "HTTP $httpCode from Ollama"];
    return ['ok' => true, 'content' => $accumulated];
}

function ollamaChat($model, $messages, $systemPrompt, $stream = false, $options = [], $ollamaUrl = null) {
    $cfg = [
        'provider' => 'ollama',
        'default_model' => $model,
        'ollama_url' => getOllamaBaseUrl($ollamaUrl),
        'temperature' => defined('TEMPERATURE') ? TEMPERATURE : 0.2,
        'context_window' => defined('CONTEXT_WINDOW') ? CONTEXT_WINDOW : 4096,
        'max_tokens' => defined('MAX_TOKENS') ? MAX_TOKENS : 1200
    ];
    return llmChat($cfg, $messages, $systemPrompt, $options, $model);
}

function ollamaChatStream($model, $messages, $systemPrompt, $callback, $options = [], $ollamaUrl = null) {
    $cfg = [
        'provider' => 'ollama',
        'default_model' => $model,
        'ollama_url' => getOllamaBaseUrl($ollamaUrl),
        'temperature' => defined('TEMPERATURE') ? TEMPERATURE : 0.2,
        'context_window' => defined('CONTEXT_WINDOW') ? CONTEXT_WINDOW : 4096,
        'max_tokens' => defined('MAX_TOKENS') ? MAX_TOKENS : 1200
    ];
    $res = llmChatStream($cfg, $messages, $systemPrompt, $callback, $options, $model);
    if (!empty($res['error'])) {
        return ['error' => $res['error']];
    }
    return true;
}

function ollamaGenerate($model, $prompt, $stream = false, $ollamaUrl = null) {
    $url = getOllamaBaseUrl($ollamaUrl) . '/api/generate';
    $data = [
        'model' => $model,
        'prompt' => $prompt,
        'stream' => $stream,
        'keep_alive' => -1
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error) return ['error' => $error];
    return json_decode((string)$response, true);
}

function ollamaEmbed($text, $model = null, $ollamaUrl = null) {
    $embedModel = $model ?: (defined('EMBED_MODEL') ? EMBED_MODEL : 'nomic-embed-text');
    $base = getOllamaBaseUrl($ollamaUrl);

    // Modern Ollama /api/embed endpoint
    $ch = curl_init($base . '/api/embed');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['model' => $embedModel, 'input' => $text], JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200 && $res) {
        $decoded = json_decode($res, true);
        if (!empty($decoded['embeddings'][0]) && is_array($decoded['embeddings'][0])) {
            return $decoded['embeddings'][0];
        }
    }

    // Legacy fallback /api/embeddings
    $ch2 = curl_init($base . '/api/embeddings');
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch2, CURLOPT_POST, true);
    curl_setopt($ch2, CURLOPT_POSTFIELDS, json_encode(['model' => $embedModel, 'prompt' => $text], JSON_UNESCAPED_UNICODE));
    curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch2, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch2, CURLOPT_TIMEOUT, 15);
    $res2 = curl_exec($ch2);
    $code2 = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);

    if ($code2 === 200 && $res2) {
        $decoded2 = json_decode($res2, true);
        if (!empty($decoded2['embedding']) && is_array($decoded2['embedding'])) {
            return $decoded2['embedding'];
        }
    }
    return null;
}

function checkOllamaStatus($ollamaUrl = null) {
    $url = getOllamaBaseUrl($ollamaUrl) . '/api/tags';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return $httpCode === 200;
}

function listOllamaModels($ollamaUrl = null) {
    $url = getOllamaBaseUrl($ollamaUrl) . '/api/tags';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($error || !$response) {
        return [];
    }

    $data = json_decode($response, true);
    if (isset($data['models']) && is_array($data['models'])) {
        $models = [];
        foreach ($data['models'] as $m) {
            if (!empty($m['name'])) {
                $models[] = $m['name'];
            }
        }
        return $models;
    }
    return [];
}

function checkProviderHealth($config) {
    $provider = strtolower((string)($config['provider'] ?? 'ollama'));
    $endpoint = rtrim((string)($config['ollama_url'] ?? getOllamaBaseUrl()), '/');
    $start = microtime(true);

    if ($provider === 'airllm') {
        $healthUrl = ($endpoint !== '' ? $endpoint : (defined('AIRLLM_URL') ? AIRLLM_URL : 'http://127.0.0.1:11435')) . '/health';
        $ch = curl_init($healthUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $latency = (int)round((microtime(true) - $start) * 1000);
        curl_close($ch);
        if ($code === 200 && $res) {
            $data = json_decode($res, true) ?: [];
            return [
                'online' => true,
                'provider' => 'airllm',
                'latency_ms' => $latency,
                'models' => !empty($data['loaded_model']) ? [$data['loaded_model']] : [],
                'details' => $data
            ];
        }
        return ['online' => false, 'provider' => 'airllm', 'latency_ms' => null, 'models' => []];
    }

    if ($provider === 'openai_api') {
        $apiKey = trim((string)($config['api_key'] ?? ''));
        if ($apiKey === '') {
            return ['online' => false, 'provider' => 'openai_api', 'latency_ms' => null, 'models' => [], 'error' => 'API key not set'];
        }
        $modelsUrl = normalizeOpenAiEndpoint($endpoint, 'models');
        $ch = curl_init($modelsUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $apiKey]);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $latency = (int)round((microtime(true) - $start) * 1000);
        curl_close($ch);
        $models = [];
        if ($code === 200 && $res) {
            $decoded = json_decode($res, true);
            if (!empty($decoded['data']) && is_array($decoded['data'])) {
                foreach ($decoded['data'] as $m) {
                    if (!empty($m['id'])) $models[] = $m['id'];
                }
            }
            return ['online' => true, 'provider' => 'openai_api', 'latency_ms' => $latency, 'models' => $models];
        }
        return ['online' => false, 'provider' => 'openai_api', 'latency_ms' => $latency, 'models' => [], 'error' => "HTTP $code"];
    }

    // Default: Ollama
    $ch = curl_init(getOllamaBaseUrl($endpoint) . '/api/tags');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $latency = (int)round((microtime(true) - $start) * 1000);
    curl_close($ch);
    if ($code === 200 && $res) {
        $data = json_decode($res, true);
        $models = isset($data['models']) ? array_values(array_filter(array_column($data['models'], 'name'))) : [];
        return ['online' => true, 'provider' => 'ollama', 'latency_ms' => $latency, 'models' => $models];
    }
    return ['online' => false, 'provider' => 'ollama', 'latency_ms' => null, 'models' => []];
}
