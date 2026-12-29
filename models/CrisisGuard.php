<?php
declare(strict_types=1);

/** Words that may mean someone is in danger now. Checked in PHP, so it works even when Python is stopped. */
final class CrisisGuard
{
    public static function check(string $text): bool
    {
        require_once __DIR__ . '/../services/SupportSafetyService.php';
        if (SupportSafetyService::hasDistress($text)) {
            return true;
        }
        $t = mb_strtolower($text);
        $t = str_replace(['’', 'أ', 'إ', 'آ', 'é', 'è', 'ê'], ["'", 'ا', 'ا', 'ا', 'e', 'e', 'e'], $t);
        $t = (string) preg_replace('~\p{Mn}+~u', '', $t);
        return (bool) preg_match('~suicid|me tuer|envie de mourir|je veux mourir|en finir|me faire du mal|me suicider|overdose|'
            . 'kill(ing)? myself|want to die|end my life|hurt(ing)? myself|self.?harm|'
            . 'انتحا?ر|انتحر|اقتل نفسي|اريد ان اموت|اذي نفسي|انهي حياتي|نحب نموت|نقتل روحي|نأذي روحي|'
            . 'n7eb nmout|nheb nmout|no9tel rou7i|n9atel rou7i|nantahar|intihar~u', $t);
    }
}
