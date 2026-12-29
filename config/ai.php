<?php

declare(strict_types=1);

$local = is_file(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
$local = is_array($local) ? $local : [];
$geminiKey = getenv('GEMINI_API_KEY') ?: (string) ($local['gemini_api_key'] ?? '');
$openaiKey = getenv('OPENAI_API_KEY') ?: (string) ($local['openai_api_key'] ?? '');
$demoMode = getenv('KHOTWA_AI_DEMO') === '1' || !empty($local['ai_demo']) || $geminiKey !== '' || $openaiKey !== '';

return [
    'enabled' => true,
    // Default to 'auto' (Gemini/OpenAI when configured, else LocalNlpEngine fallback).
    // Set KHOTWA_AI_PROVIDER=local (or 'ai_provider' => 'local' in config/local.php)
    // only if ai_service exposes /health, /llm, and /embed.
    'provider' => getenv('KHOTWA_AI_PROVIDER') ?: (string) ($local['ai_provider'] ?? 'auto'),
    'demo_mode' => $demoMode,
    'api_key' => $openaiKey,
    'gemini_api_key' => $geminiKey,
    'gemini_model' => getenv('KHOTWA_GEMINI_MODEL') ?: (string) ($local['gemini_model'] ?? 'gemini-flash-lite-latest'),
    'gemini_embed_model' => getenv('KHOTWA_GEMINI_EMBED_MODEL') ?: (string) ($local['gemini_embed_model'] ?? 'gemini-embedding-001'),
    'endpoint' => 'https://api.openai.com/v1/moderations',
    'model' => 'omni-moderation-latest',
    'timeout' => 10
];