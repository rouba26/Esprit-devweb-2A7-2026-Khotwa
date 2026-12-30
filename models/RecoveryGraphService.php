<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/LocalNlpEngine.php';

/**
 * Recovery Journey Extension · Personal Recovery Knowledge Graph (read-only).
 * Constructs a weighted graph linking the user's real Goals, Categories, Emotions,
 * and Journal Themes with co-occurrence edges and mood correlations.
 */
class RecoveryGraphService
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
     * @return array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>, summary: array<string, int>}
     */
    public function build(int $uid): array
    {
        $nodes = [];
        $edges = [];
        $edgeMap = [];

        $addNode = static function (string $id, string $label, string $kind, float $weight = 1.0, array $meta = []) use (&$nodes): void {
            if (!isset($nodes[$id])) {
                $nodes[$id] = ['id' => $id, 'label' => $label, 'kind' => $kind, 'weight' => $weight, 'meta' => $meta];
            } else {
                $nodes[$id]['weight'] += $weight;
            }
        };

        $addEdge = static function (string $a, string $b, string $relation, float $weight = 1.0) use (&$edges, &$edgeMap): void {
            $k = $a < $b ? "$a|$b" : "$b|$a";
            if (!isset($edgeMap[$k])) {
                $edgeMap[$k] = count($edges);
                $edges[] = ['source' => $a, 'target' => $b, 'relation' => $relation, 'weight' => $weight];
            } else {
                $edges[$edgeMap[$k]]['weight'] += $weight;
            }
        };

        $goals = $this->safeAll(
            'SELECT id, titre, categorie, statut, valeur_depart, valeur_cible, unite FROM goals WHERE user_id = ? LIMIT 25',
            [$uid]
        );
        $progress = $this->safeAll(
            'SELECT p.goal_id, p.valeur, p.humeur, p.note FROM progress p
             JOIN goals g ON g.id = p.goal_id WHERE g.user_id = ? ORDER BY p.date_saisie DESC LIMIT 200',
            [$uid]
        );
        $byGoal = [];
        foreach ($progress as $p) {
            $byGoal[(int) $p['goal_id']][] = $p;
        }

        $catLabels = ['tabac' => 'Tobacco', 'alcool' => 'Alcohol', 'drogues' => 'Substances', 'autre' => 'Wellbeing & Habits'];
        $moodLabels = [1 => 'Very hard', 2 => 'Hard', 3 => 'In between', 4 => 'Good', 5 => 'Very good'];

        // Central user anchor
        $addNode('me', 'My Journey', 'center', 5.0);

        foreach ($goals as $g) {
            $gid = (int) $g['id'];
            $gNode = 'goal_' . $gid;
            $entries = $byGoal[$gid] ?? [];
            $s = (float) $g['valeur_depart'];
            $t = (float) $g['valeur_cible'];
            $latest = $entries ? (float) $entries[0]['valeur'] : null;
            $pct = ($latest !== null && abs($t - $s) >= 0.0001)
                ? (int) max(0, min(100, round((($latest - $s) / ($t - $s)) * 100)))
                : ($g['statut'] === 'atteint' ? 100 : 0);

            $addNode($gNode, mb_strimwidth((string) $g['titre'], 0, 26, '…'), 'goal', 2.0 + ($pct / 50.0), [
                'full_title' => (string) $g['titre'],
                'pct'        => $pct,
                'status'     => (string) $g['statut'],
                'entries'    => count($entries),
            ]);

            $cat = (string) $g['categorie'];
            $catNode = 'cat_' . $cat;
            $addNode($catNode, $catLabels[$cat] ?? ucfirst($cat), 'category', 2.5);
            $addEdge('me', $catNode, 'focus', 2.0);
            $addEdge($catNode, $gNode, 'includes', 1.5);

            // Connect goal to dominant mood logged on it
            if ($entries) {
                $avgMood = (int) round(array_sum(array_column($entries, 'humeur')) / count($entries));
                $mNode = 'mood_' . max(1, min(5, $avgMood));
                $addNode($mNode, 'Mood: ' . ($moodLabels[max(1, min(5, $avgMood))] ?? 'In between'), 'mood', 1.5);
                $addEdge($gNode, $mNode, 'feels', (float) count($entries));

                // Extract NLP emotion/theme from progress notes
                foreach ($entries as $e) {
                    $note = trim((string) ($e['note'] ?? ''));
                    if ($note === '') {
                        continue;
                    }
                    $nlp = LocalNlpEngine::analyze($note);
                    if (($nlp['dominant'] ?? 'neutral') !== 'neutral') {
                        $eNode = 'emo_' . $nlp['dominant'];
                        $addNode($eNode, (string) $nlp['label'], 'theme', 1.2);
                        $addEdge($gNode, $eNode, 'note_signal', 1.0);
                    }
                }
            }
        }

        // Pull themes from private reflections (read-only)
        $refs = $this->safeAll(
            'SELECT fier, appris, ameliorer FROM reflections WHERE user_id = ? ORDER BY date_reflexion DESC LIMIT 20',
            [$uid]
        );
        foreach ($refs as $r) {
            $txt = trim(((string) ($r['fier'] ?? '')) . ' ' . ((string) ($r['appris'] ?? '')) . ' ' . ((string) ($r['ameliorer'] ?? '')));
            if ($txt === '') {
                continue;
            }
            $nlp = LocalNlpEngine::analyze($txt);
            if (($nlp['dominant'] ?? 'neutral') !== 'neutral') {
                $eNode = 'emo_' . $nlp['dominant'];
                $addNode($eNode, (string) $nlp['label'], 'theme', 1.3);
                $addEdge('me', $eNode, 'reflection', 1.0);
            }
        }

        return [
            'nodes'   => array_values($nodes),
            'edges'   => $edges,
            'summary' => [
                'nodes' => count($nodes),
                'edges' => count($edges),
                'goals' => count($goals),
            ],
        ];
    }
}
