<?php

declare(strict_types=1);

class ModerationService
{
    private array $config;

    public function __construct()
    {
        $this->config = require __DIR__ . '/../config/ai.php';
    }

    private function unavailable(): array
    {
        return [
            'ai_status' => 'indisponible',
            'ai_flagged' => null,
            'ai_score' => null,
            'ai_categories' => null,
            'ai_analyzed_at' => null
        ];
    }

    public function analyze(
        string $commentaire,
        bool $demoAuthorized = false
    ): array
    {
        $commentaire = trim($commentaire);

        if ($commentaire === '') {
            return [
                'ai_status' => 'analyse',
                'ai_flagged' => 0,
                'ai_score' => 0,
                'ai_categories' => [],
                'ai_analyzed_at' => date('Y-m-d H:i:s')
            ];
        }

        if (
            !$demoAuthorized ||
            !$this->config['enabled'] ||
            empty($this->config['api_key']) ||
            !function_exists('curl_init')
        ) {
            return $this->unavailable();
        }

        try {
            $payload = json_encode([
                'model' => $this->config['model'],
                'input' => $commentaire
            ], JSON_THROW_ON_ERROR);

            $curl = curl_init($this->config['endpoint']);

            if ($curl === false) {
                return $this->unavailable();
            }

            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_TIMEOUT => (int) $this->config['timeout'],
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' .
                    $this->config['api_key']
                ],
                CURLOPT_POSTFIELDS => $payload
            ]);

            $response = curl_exec($curl);

            $curlError = curl_errno($curl);
            $httpCode = curl_getinfo(
                $curl,
                CURLINFO_HTTP_CODE
            );

            curl_close($curl);

            if ($response === false || $httpCode !== 200) {
                error_log('Khotwa moderation: HTTP ' . $httpCode . ', cURL ' . $curlError);
                return $this->unavailable();
            }

            $data = json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $result = $data['results'][0] ?? null;

            if (
                !is_array($result) ||
                !isset($result['flagged']) ||
                !is_bool($result['flagged']) ||
                !is_array($result['categories'] ?? null) ||
                !is_array($result['category_scores'] ?? null) ||
                empty($result['category_scores'])
            ) {
                return $this->unavailable();
            }

            $scores = $result['category_scores'];
            $maxScore = round(max($scores) * 100, 2);

            $categories = [];

            foreach ($result['categories'] as $name => $flagged) {
                $categories[$name] = [
                    'detected' => (bool) $flagged,
                    'score' => round(
                        ($scores[$name] ?? 0) * 100,
                        2
                    )
                ];
            }

            return [
                'ai_status' => 'analyse',
                'ai_flagged' => $result['flagged'] ? 1 : 0,
                'ai_score' => $maxScore,
                'ai_categories' => $categories,
                'ai_analyzed_at' => date('Y-m-d H:i:s')
            ];

        } catch (Throwable $e) {
            return $this->unavailable();
        }
    }
}