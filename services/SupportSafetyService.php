<?php
declare(strict_types=1);

/**
 * Shared safety checks for M4 AI features:
 * - Fixed distress rules (EN, FR, AR, Tunisian darija in Latin letters) run BEFORE any AI call.
 * - Basic PII stripping (emails, phone numbers, self-introduced names, session username).
 */
class SupportSafetyService
{
    /** Distress expressions across English, French, Arabic and Tunisian darija (Latin script). */
    private const DISTRESS_TERMS = [
        // English
        'suicide', 'suicidal', 'kill myself', 'end my life', 'want to die', 'wanna die',
        'better off dead', 'hurt myself', 'self-harm', 'self harm', 'cut myself',
        'overdose', 'no reason to live', 'dont want to live', "don't want to live",
        'take my own life', 'take my life', 'ending it all',
        // French
        'suicider', 'me suicider', 'me tuer', 'envie de mourir', 'je veux mourir',
        'en finir avec la vie', 'en finir', 'plus envie de vivre', 'me faire du mal',
        'mettre fin à mes jours', 'mettre fin a mes jours', 'mieux mort', 'mieux morte',
        'me couper les veines', 'envie de disparaître',
        // Arabic
        'انتحار', 'أنتحر', 'ننتحر', 'أقتل نفسي', 'نقتل روحي', 'بغيت نموت', 'نحب نموت',
        'أريد أن أموت', 'ما عادش نحب نعيش', 'ماعادش نحب نعيش', 'نأذي روحي', 'أؤذي نفسي',
        'جرعة زائدة', 'ننهي حياتي', 'أنهي حياتي', 'كرهت حياتي', 'ملليت من الدنيا',
        'نقص عروقي', 'نرمي روحي',
        // Tunisian darija (Latin letters / Arabizi)
        'nheb nmout', 'n7eb nmout', 'no9tel rou7i', 'no9tel rouhi', 'noqtel rouhi',
        'no9tel rohi', 'noqtel rohi', 'bech no9tel rou7i', 'bech nenta7er', 'nenta7er',
        'nentaher', 'n9os 3rou9i', 'nqos 3rouqi', 'ma 3adech nheb n3ich', 'ma3adech nheb n3ich',
        'ma3adech n7eb n3ich', 'na3mel fi rou7i 7aja', 'na3mel fi rouhi haja',
        'na7i rou7i', 'nahi rou7i', 'nahi rouhi', 'nmout 5ir', 'nmout khir',
        'narmi rou7i', 'narmi rouhi', 'na3mel overdose', 'karah 7yeti', 'karaht 7yeti',
        'karaht hyeti', 'krahit hyeti',
    ];

    public static function hasDistress(string $text): bool
    {
        $normalized = self::fold($text);
        if ($normalized === '') {
            return false;
        }
        foreach (self::DISTRESS_TERMS as $term) {
            $pattern = '/(?<![\pL\d])' . preg_quote(self::fold($term), '/') . '(?![\pL\d])/iu';
            if (preg_match($pattern, $normalized) === 1) {
                return true;
            }
        }
        return false;
    }

    /** Same spelling for both sides: no accents, no Arabic vowel marks or hamza forms, one kind of apostrophe. */
    private static function fold(string $text): string
    {
        $t = strtr(mb_strtolower($text, 'UTF-8'), ['’' => "'", 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ـ' => '']);
        $t = (string) preg_replace('/\p{Mn}+/u', '', $t);
        return trim((string) preg_replace('/\s+/u', ' ', $t));
    }

    public static function distressMessage(): string
    {
        return 'What you shared matters and we take it seriously. If you are in danger or thinking about hurting yourself, call SAMU 190 right away or reach out to someone you trust. You are not alone.';
    }

    /**
     * Removes email addresses, phone numbers, self-introduced names, and optionally the user's username
     * before sending text to an external AI provider.
     */
    public static function scrubPii(string $text, ?string $username = null): string
    {
        $clean = $text;

        // Emails
        $clean = (string) preg_replace('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', '[email]', $clean);

        // Phone numbers (international + Tunisian 8-digit formats with optional spaces/dashes)
        $clean = (string) preg_replace('/(?<!\d)(?:\+?\d[\d\s.\-()]{6,}\d)(?!\d)/', '[phone]', $clean);

        // Self-introduced names in EN / FR / AR / Darija
        $clean = (string) preg_replace(
            '/\b(my name is|i am called|call me|je m\'appelle|je suis|mon nom est|ana ismi|ismi)\s+([A-ZÀ-ÿ][a-zà-ÿ\-]{1,24})/iu',
            '$1 [name]',
            $clean
        );
        $clean = (string) preg_replace(
            '/(اسمي|أنا اسمي)\s+([\p{Arabic}]{2,24})/u',
            '$1 [name]',
            $clean
        );

        // Strip current account username if long enough to avoid false positives
        if ($username !== null) {
            $u = trim($username);
            if (mb_strlen($u, 'UTF-8') >= 3) {
                $clean = (string) preg_replace('/(?<![\pL\d])' . preg_quote($u, '/') . '(?![\pL\d])/iu', '[name]', $clean);
            }
        }

        return trim($clean);
    }
}
