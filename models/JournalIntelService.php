<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/LocalNlpEngine.php';

/**
 * Recovery Journey Extension · Multimodal Journal Intelligence (read-only, 100% local).
 * Synthesizes text signals from progress notes, hard-day notes, and reflections
 * alongside numeric mood scores to measure text-mood alignment and surface themes.
 */
class JournalIntelService
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    private function safeAll(string $sql, array $params): array
    {
        try {
            $st = $this->db->prepare($sql);
            $st->execute($params);
            return $st->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            if (in_array($e->getCode(), ['42S02', '42S22'], true)) {
                return [];
            }
            throw $e;
        }
    }

    /**
     * Analyzes a single piece of text strictly in memory (nothing saved).
     *
     * @return array<string, mixed>
     */
    public function analyzeText(string $text): array
    {
        $clean = trim(strip_tags($text));
        if ($clean === '') {
            return ['ok' => false, 'error' => 'Write a short line to analyze.'];
        }
        $nlp = LocalNlpEngine::analyze(mb_substr($clean, 0, 1200));
        $tokens = LocalNlpEngine::tokenize($clean);
        $topTerms = array_count_values($tokens);
        arsort($topTerms);

        return [
            'ok'         => true,
            'dominant'   => $nlp['dominant'],
            'label'      => $nlp['label'],
            'confidence' => $nlp['confidence'],
            'signals'    => $nlp['signals'],
            'keywords'   => array_slice(array_keys($topTerms), 0, 8),
            'prompt'     => $this->promptFor((string) $nlp['dominant']),
            'cta'        => $nlp['cta'],
            'route'      => $nlp['route'],
        ];
    }

    /**
     * Builds the user's Multimodal Journal Intelligence report from real entries.
     *
     * @return array<string, mixed>
     */
    public function summarize(int $uid): array
    {
        $pNotes = $this->safeAll(
            'SELECT p.date_saisie AS day, p.humeur AS mood, p.note AS text, "progress" AS src
             FROM progress p JOIN goals g ON g.id = p.goal_id
             WHERE g.user_id = ? AND p.note IS NOT NULL AND p.note <> ""
             ORDER BY p.date_saisie DESC LIMIT 100',
            [$uid]
        );
        $hNotes = $this->safeAll(
            'SELECT day, feeling AS mood, note AS text, "hard_day" AS src
             FROM journey_marks WHERE user_id = ? AND note IS NOT NULL AND note <> ""
             ORDER BY day DESC LIMIT 100',
            [$uid]
        );
        $refs = $this->safeAll(
            'SELECT date_reflexion AS day, CONCAT_WS(" ", fier, appris, ameliorer) AS text, "reflection" AS src
             FROM reflections WHERE user_id = ? ORDER BY date_reflexion DESC LIMIT 50',
            [$uid]
        );

        $docs = array_merge($pNotes, $hNotes, $refs);
        $emotions = [];
        $keywords = [];
        $aligned = 0;
        $compared = 0;

        foreach ($docs as $d) {
            $txt = trim((string) ($d['text'] ?? ''));
            if ($txt === '') {
                continue;
            }
            $nlp = LocalNlpEngine::analyze($txt);
            $dom = (string) ($nlp['dominant'] ?? 'neutral');
            if ($dom !== 'neutral') {
                $emotions[$dom] = [
                    'key'   => $dom,
                    'label' => (string) $nlp['label'],
                    'count' => ($emotions[$dom]['count'] ?? 0) + 1,
                ];
            }
            foreach (LocalNlpEngine::tokenize($txt) as $tok) {
                $keywords[$tok] = ($keywords[$tok] ?? 0) + 1;
            }
            if (isset($d['mood']) && is_numeric($d['mood']) && $dom !== 'neutral') {
                $m = (int) $d['mood'];
                $compared++;
                $isPosText = ($dom === 'hopeful');
                $isNegText = in_array($dom, ['heavy', 'anxious', 'lonely', 'craving'], true);
                if (($isPosText && $m >= 4) || ($isNegText && $m <= 3)) {
                    $aligned++;
                }
            }
        }

        usort($emotions, static fn($a, $b) => $b['count'] <=> $a['count']);
        arsort($keywords);

        $dominantKey = $emotions ? (string) $emotions[0]['key'] : 'neutral';
        $alignmentPct = $compared > 0 ? (int) round(($aligned / $compared) * 100) : null;

        return [
            'doc_count'     => count($docs),
            'sources'       => [
                'progress'   => count($pNotes),
                'hard_day'   => count($hNotes),
                'reflection' => count($refs),
            ],
            'emotions'      => array_slice($emotions, 0, 6),
            'keywords'      => array_slice($keywords, 0, 12, true),
            'alignment_pct' => $alignmentPct,
            'compared'      => $compared,
            'dominant'      => $dominantKey,
            'prompt'        => $this->promptFor($dominantKey),
        ];
    }

    private function promptFor(string $dominant): string
    {
        return match ($dominant) {
            'craving'        => 'When the urge appeared, what small pause or environment change helped you keep going for 10 minutes?',
            'lonely'         => 'Who is one person — or one circle here — you could send a two-word hello to today?',
            'family_tension' => 'What boundary or calm sentence would make your next conversation feel safer?',
            'anxious'        => 'Which one thing on your mind today is actually inside your control right now?',
            'heavy'          => 'Even on a heavy day, what is one tiny act of care you still gave yourself?',
            'hopeful'        => 'What helped create this momentum? Write it down so you can return to it on a harder day.',
            default          => 'Write one honest sentence about what felt easiest and what felt hardest today.',
        };
    }
}
