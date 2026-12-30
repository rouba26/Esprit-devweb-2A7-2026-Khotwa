<?php
declare(strict_types=1);

/** Numbers of the back office dashboard: what is waiting, and one line per module. Totals only, no personal content. */
class OverviewModel
{
    public function __construct(private PDO $db) {}
    private function n(string $sql): int { return (int) $this->db->query($sql)->fetchColumn(); }

    public function all(): array
    {
        $rate = $this->db->query("SELECT COUNT(*) n, AVG(CAST(details AS UNSIGNED)) a FROM logs WHERE action = 'site_rating'")->fetch();
        return [
            'rating' => ['n' => (int) $rate['n'], 'avg' => $rate['a'] === null ? null : round((float) $rate['a'], 1)],
            'unanswered' => $this->n("SELECT COUNT(*) FROM appointments WHERE statut = 'en_attente' AND TIMESTAMP(date_rdv, heure) > NOW()"),
            // section => [[number, one, many], ...]
            'modules' => [
                'orientation' => [[$this->n('SELECT COUNT(*) FROM assessments'), 'self-assessment', 'self-assessments'], [$this->n('SELECT COUNT(*) FROM questions WHERE actif = 1'), 'question asked', 'questions in use']],
                'medical' => [[$this->n("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 1"), 'professional', 'professionals'], [$this->n("SELECT COUNT(*) FROM appointments WHERE statut IN ('en_attente','confirme') AND TIMESTAMP(date_rdv, heure) > NOW()"), 'appointment ahead', 'appointments ahead']],
                'recovery' => [[$this->n('SELECT COUNT(*) FROM journey_worlds'), 'world', 'worlds'], [$this->n("SELECT COUNT(*) FROM journey_steps WHERE status = 'done'"), 'goal reached', 'goals reached']],
                'support' => [[$this->n("SELECT COUNT(*) FROM support_groups WHERE statut = 'actif'"), 'open circle', 'open circles'], [$this->n("SELECT COUNT(*) FROM posts WHERE type = 'public'"), 'message', 'messages']],
                'education' => [[$this->n("SELECT COUNT(*) FROM lessons WHERE statut = 'publie'"), 'published lesson', 'published lessons'], [$this->n('SELECT COUNT(*) FROM quizzes'), 'quiz or game', 'quizzes and games']],
                'community' => [[$this->n('SELECT COUNT(*) FROM campaigns WHERE CURDATE() BETWEEN date_debut AND date_fin'), 'campaign now', 'campaigns now'], [$this->n("SELECT COUNT(*) FROM events WHERE statut = 'publie' AND TIMESTAMP(date_event, heure) > NOW()"), 'event ahead', 'events ahead']],
            ],
        ];
    }
}
