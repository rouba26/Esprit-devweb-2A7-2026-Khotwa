<?php
declare(strict_types=1);

/** Five-step rating at the end of the page. One line per member in the existing `logs` table (action site_rating). */
final class RatingController
{
    private const ACTION = 'site_rating';

    /** The member's own rating, 0 when there is none */
    public static function mine(): int
    {
        if (empty($_SESSION['user_id'])) { return 0; }
        try {
            $q = Database::getConnexion()->prepare('SELECT details FROM logs WHERE user_id = ? AND action = ? ORDER BY id DESC LIMIT 1');
            $q->execute([$_SESSION['user_id'], self::ACTION]);
            return (int) $q->fetchColumn();
        } catch (Throwable $e) { return 0; }
    }

    /** Visitors never get here: index.php sends them to the sign-in window first */
    public function save(): never
    {
        $raw = $_POST['score'] ?? '';
        $score = is_string($raw) && preg_match('/^[1-5]$/', $raw) ? (int) $raw : 0;
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { $this->answer(405, false); }
        if (!UserController::checkCsrf()) { $this->answer(403, false); }
        if ($score === 0) { $this->answer(422, false); }
        try {
            $db = Database::getConnexion(); $me = $_SESSION['user_id'];
            $q = $db->prepare('SELECT id FROM logs WHERE user_id = ? AND action = ? ORDER BY id DESC LIMIT 1');
            $q->execute([$me, self::ACTION]); $id = $q->fetchColumn();
            // rating again replaces the first one
            if ($id) { $db->prepare('UPDATE logs SET details = ?, created_at = NOW() WHERE id = ?')->execute([$score . '/5', $id]); }
            else { $db->prepare('INSERT INTO logs (user_id, action, details) VALUES (?, ?, ?)')->execute([$me, self::ACTION, $score . '/5']); }
        } catch (Throwable $e) { $this->answer(500, false); }
        $this->answer(200, true);
    }

    /** Back office: how members rate the site. Names stay out of this page. */
    public function adminList(): void
    {
        UserController::requireRole('admin');
        $rows = Database::getConnexion()->query("SELECT details, created_at FROM logs WHERE action = '" . self::ACTION . "' ORDER BY created_at DESC, id DESC")->fetchAll();
        $spread = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        foreach ($rows as $r) { $n = (int) $r['details']; if (isset($spread[$n])) { $spread[$n]++; } }
        $count = array_sum($spread); $sum = 0; foreach ($spread as $n => $c) { $sum += $n * $c; }
        $average = $count ? round($sum / $count, 1) : null;
        require __DIR__ . '/../views/backoffice/logs/ratings.php';
    }

    private function answer(int $code, bool $ok): never
    {
        http_response_code($code); header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
        echo json_encode(['ok' => $ok]); exit;
    }
}
