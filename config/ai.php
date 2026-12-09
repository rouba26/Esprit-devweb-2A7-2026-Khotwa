<?php

declare(strict_types=1);

return [
    'enabled' => true,
    'demo_mode' => getenv('KHOTWA_AI_DEMO') === '1',
    'api_key' => getenv('OPENAI_API_KEY') ?: '',
    'endpoint' => 'https://api.openai.com/v1/moderations',
    'model' => 'omni-moderation-latest',
    'timeout' => 10
];