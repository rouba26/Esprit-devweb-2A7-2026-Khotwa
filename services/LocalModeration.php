<?php
declare(strict_types=1);
class LocalModeration
{
    public static function flagged(string $text): bool
    {
        $text = mb_strtolower($text, 'UTF-8');
        return preg_match('/(?<![\p{L}\p{N}])(?:idiot(?:e|s|es)?|imbécile|connard|connasse|stupid|fuck|bitch|merde|7mar|hmar|bhim|بهيم|حمار|غبي)(?![\p{L}\p{N}])/u', $text) === 1;
    }
}
