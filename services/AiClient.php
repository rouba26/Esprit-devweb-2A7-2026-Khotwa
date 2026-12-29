<?php
declare(strict_types=1);

/**
 * Shared server-side AI client for M4 features (Mes Mots, Les Échos).
 * Supports Gemini (GEMINI_API_KEY) and OpenAI (OPENAI_API_KEY) via environment variables.
 * Never exposes keys to the browser.
 */
class AiClient
{
    public static function config(): array
    {
        $cfg = require __DIR__ . '/../config/ai.php';
        return is_array($cfg) ? $cfg : [];
    }

    public static function provider(): string
    {
        $cfg = self::config();
        if (!empty($cfg['enabled']) && ($cfg['provider'] ?? 'local') === 'local') {
            static $local;   // asked once per page
            require_once __DIR__ . '/../models/LocalAiClient.php';
            $local ??= (LocalAiClient::post('/health', [], 1.5)['llm'] ?? false) ? 'local' : 'none';
            return $local;
        }
        if (empty($cfg['enabled']) || empty($cfg['demo_mode']) || !function_exists('curl_init')) {
            return 'none';
        }
        if (!empty($cfg['gemini_api_key'])) {
            return 'gemini';
        }
        if (!empty($cfg['api_key'])) {
            return 'openai';
        }
        return 'none';
    }

    public static function isAvailable(): bool
    {
        return self::provider() !== 'none';
    }

    /**
     * Sends chat messages ([['role' => 'system'|'user'|'assistant', 'content' => '...']]) and returns plain text.
     */
    public static function chat(array $messages, int $maxTokens = 450, float $temperature = 0.4): string
    {
        $cfg = self::config();
        $provider = self::provider();
        if ($provider === 'local') {
            $r = LocalAiClient::post('/llm', ['messages' => array_values($messages), 'max_tokens' => max(16, min(900, $maxTokens)), 'temperature' => $temperature], 180.0);
            if (empty($r['reply'])) {
                throw new RuntimeException('AI unavailable');
            }
            return (string) $r['reply'];
        }
        if ($provider === 'gemini') {
            return self::chatGemini($cfg, $messages, $maxTokens, $temperature);
        }
        if ($provider === 'openai') {
            return self::chatOpenAi($cfg, $messages, $maxTokens, $temperature);
        }
        throw new RuntimeException('AI unavailable');
    }

    /**
     * Returns an embedding vector for text, or null if unavailable/failed.
     */
    public static function embed(string $text): ?array
    {
        $cfg = self::config();
        $provider = self::provider();
        $input = mb_substr(trim($text), 0, 1500);
        if ($input === '') {
            return null;
        }
        if ($provider === 'local') {
            $vector = LocalAiClient::post('/embed', ['text' => $input], 60.0)['vector'] ?? null;
            return is_array($vector) && $vector ? array_map('floatval', $vector) : null;
        }
        if ($provider === 'gemini') {
            return self::embedGemini($cfg, $input);
        }
        if ($provider === 'openai') {
            return self::embedOpenAi($cfg, $input);
        }
        return null;
    }

    private static function chatGemini(array $cfg, array $messages, int $maxTokens, float $temperature): string
    {
        $systemParts = [];
        $contents = [];
        foreach ($messages as $m) {
            if (!is_array($m) || !isset($m['role'], $m['content'])) {
                continue;
            }
            $role = (string) $m['role'];
            $text = (string) $m['content'];
            if ($role === 'system') {
                $systemParts[] = $text;
                continue;
            }
            $contents[] = [
                'role' => $role === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $text]],
            ];
        }
        if (!$contents) {
            throw new RuntimeException('Empty prompt');
        }

        $payload = [
            'contents' => $contents,
            'generationConfig' => [
                'maxOutputTokens' => $maxTokens,
                'temperature' => $temperature,
            ],
        ];
        if ($systemParts) {
            $payload['systemInstruction'] = [
                'parts' => [['text' => implode("\n\n", $systemParts)]],
            ];
        }

        $model = rawurlencode((string) ($cfg['gemini_model'] ?? 'gemini-flash-latest'));
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';

        $curl = curl_init($url);
        if ($curl === false) {
            throw new RuntimeException('AI unavailable');
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $cfg['gemini_api_key'],
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
        ]);
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $data = is_string($raw) ? json_decode($raw, true) : null;
        $answer = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($status !== 200 || !is_string($answer) || trim($answer) === '') {
            throw new RuntimeException('Gemini unavailable (HTTP ' . $status . ')');
        }
        return trim($answer);
    }

    private static function embedGemini(array $cfg, string $input): ?array
    {
        $model = rawurlencode((string) ($cfg['gemini_embed_model'] ?? 'gemini-embedding-001'));
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':embedContent';

        $curl = curl_init($url);
        if ($curl === false) {
            return null;
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $cfg['gemini_api_key'],
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'content' => ['parts' => [['text' => $input]]],
            ], JSON_THROW_ON_ERROR),
        ]);
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $data = is_string($raw) ? json_decode($raw, true) : null;
        $vec = $data['embedding']['values'] ?? null;
        if ($status !== 200 || !is_array($vec) || !$vec) {
            return null;
        }
        return array_map('floatval', $vec);
    }

    private static function chatOpenAi(array $cfg, array $messages, int $maxTokens, float $temperature): string
    {
        $curl = curl_init('https://api.openai.com/v1/chat/completions');
        if ($curl === false) {
            throw new RuntimeException('AI unavailable');
        }
        $model = getenv('KHOTWA_CHAT_MODEL') ?: 'gpt-4o-mini';
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $cfg['api_key'],
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => $model,
                'messages' => $messages,
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
            ], JSON_THROW_ON_ERROR),
        ]);
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $data = is_string($raw) ? json_decode($raw, true) : null;
        $content = $data['choices'][0]['message']['content'] ?? null;
        if ($status !== 200 || !is_string($content) || trim($content) === '') {
            throw new RuntimeException('OpenAI unavailable (HTTP ' . $status . ')');
        }
        return trim($content);
    }

    private static function embedOpenAi(array $cfg, string $input): ?array
    {
        $curl = curl_init('https://api.openai.com/v1/embeddings');
        if ($curl === false) {
            return null;
        }
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $cfg['api_key'],
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model' => 'text-embedding-3-small',
                'input' => $input,
            ], JSON_THROW_ON_ERROR),
        ]);
        $raw = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $data = is_string($raw) ? json_decode($raw, true) : null;
        $vec = $data['data'][0]['embedding'] ?? null;
        if ($status !== 200 || !is_array($vec) || !$vec) {
            return null;
        }
        return array_map('floatval', $vec);
    }
}
