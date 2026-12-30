<?php
declare(strict_types=1);

/** Calls to the local Python service (folder ai_service). Every failure returns null: the site works without it. */
final class LocalAiClient
{
    /** Shared secret, written once in storage/ (never sent to the browser). */
    public static function token(): string
    {
        $file = __DIR__ . '/../storage/ai_token.txt';
        if (!is_file($file)) {
            $h = @fopen($file, 'x');
            if ($h) { fwrite($h, bin2hex(random_bytes(32))); fclose($h); }
        }
        return trim((string) @file_get_contents($file));
    }

    public static function post(string $path, array $data, float $timeout = 2.0): ?array
    {
        $cfg = require __DIR__ . '/../config/journey_ai.php';
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'timeout' => $timeout, 'follow_location' => 0,
            'header' => "Content-Type: application/json\r\nX-Khotwa-Token: " . self::token() . "\r\n",
            'content' => json_encode($data, JSON_UNESCAPED_UNICODE)]]);
        $res = @file_get_contents($cfg['base'] . $path, false, $ctx);
        $json = $res === false ? null : json_decode($res, true);
        return is_array($json) ? $json : null;
    }
}
