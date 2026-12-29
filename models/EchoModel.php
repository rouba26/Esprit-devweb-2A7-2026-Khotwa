<?php
declare(strict_types=1);

/**
 * M4 · Feature 2: Les Échos — constants and similarity helpers.
 */
class EchoModel
{
    public const MAX_RESULTS = 3;
    public const MIN_EMBEDDING_SCORE = 0.35;
    public const MIN_LOCAL_SCORE = 0.55;   // bge-m3 gives higher similarities: check with real examples
    public const MIN_KEYWORD_SCORE = 0.12;
    public const EMBEDDING_MODEL = 'text-embedding-3-small';

    /** Stop words excluded from keyword fallback matching. */
    public const STOP_WORDS = [
        'the', 'and', 'for', 'are', 'but', 'not', 'you', 'all', 'can', 'her', 'was', 'one', 'our', 'out',
        'has', 'have', 'had', 'this', 'that', 'with', 'from', 'they', 'been', 'will', 'what', 'when', 'where',
        'who', 'how', 'why', 'very', 'just', 'like', 'also', 'into', 'than', 'then', 'about', 'would', 'could',
        'should', 'today', 'day', 'days', 'very', 'feel', 'feeling', 'feels', 'really', 'dont', 'didnt',
        'les', 'des', 'une', 'est', 'sont', 'pour', 'par', 'sur', 'dans', 'avec', 'plus', 'pas', 'que', 'qui',
        'quoi', 'mais', 'tout', 'tous', 'moi', 'toi', 'lui', 'elle', 'nous', 'vous', 'leur', 'mes', 'tes', 'ses',
        'mon', 'ton', 'son', 'aux', 'cest', 'etre', 'avoir', 'faire', 'comme', 'bien', 'mal', 'tres', 'suis',
        'من', 'في', 'على', 'إلى', 'عن', 'مع', 'هذا', 'هذه', 'التي', 'الذي', 'كان', 'كنت', 'أنا', 'انت', 'نحن',
        'ولا', 'لكن', 'أو', 'كل', 'بعد', 'قبل', 'حتى', 'بس', 'اللي', 'الي', 'فما', 'ما',
    ];

    /**
     * Computes cosine similarity between two equal-length float vectors.
     */
    public static function cosineSimilarity(array $a, array $b): float
    {
        $n = min(count($a), count($b));
        if ($n === 0) {
            return 0.0;
        }
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $x = (float) $a[$i];
            $y = (float) $b[$i];
            $dot += $x * $y;
            $normA += $x * $x;
            $normB += $y * $y;
        }
        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }
        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Extracts normalized keywords for fallback matching when AI is unavailable.
     * @return string[]
     */
    public static function keywords(string $text): array
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $parts = preg_split('/[^\pL\d]+/u', $lower) ?: [];
        $stop = array_flip(self::STOP_WORDS);
        $out = [];
        foreach ($parts as $w) {
            if (mb_strlen($w, 'UTF-8') < 3 || isset($stop[$w])) {
                continue;
            }
            $out[$w] = true;
        }
        return array_keys($out);
    }
}
