<?php
/**
 * M4 · Emotional & Social Support — "My support space" hub, daily mood check-in,
 * the calm corner, supportive reactions, and their back-office statistics.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/WellbeingModel.php';
require_once __DIR__ . '/../models/CompanionStore.php';
require_once __DIR__ . '/UserController.php';

class WellbeingController
{
    private WellbeingModel $model;

    public function __construct()
    {
        $this->model = new WellbeingModel();
    }

    private function me(): int { return (int) $_SESSION['user_id']; }

    /** The companion page saves without reloading: it sends live=1 and reads a short JSON answer. */
    private function live(): bool { return ($_POST['live'] ?? '') === '1'; }

    private function answer(bool $ok, string $text, array $more = [], int $code = 200): void
    {
        http_response_code($ok ? $code : ($code === 200 ? 422 : $code));
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'text' => t($text)] + $more, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function requirePost(string $backTo, array $params = []): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) {
            if ($this->live()) { $this->answer(false, 'Invalid request or expired security token.', [], 403); }
            flash('error', 'Invalid request or expired security token.');
            redirect($backTo, $params);
        }
    }

    private function log(string $action, string $details = ''): void
    {
        Database::getConnexion()->prepare('INSERT INTO logs (user_id, action, details, ip) VALUES (:u, :a, :d, :ip)')
            ->execute(['u' => $this->me(), 'a' => $action, 'd' => mb_substr($details, 0, 255), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '']);
    }

    /** "My little light": the companion, today's mood, the last 30 days, and the doors to every support tool. */
    public function space(): void
    {
        UserController::requireAuth();
        $uid = $this->me();
        $today   = $this->model->todayMood($uid);
        $history = $this->model->moodHistory($uid, 30);
        $companion = (new CompanionStore())->get($uid);
        $db = Database::getConnexion();
        $c = $db->prepare("SELECT
              (SELECT COUNT(*) FROM posts WHERE user_id = :u1 AND type = 'public') AS posts,
              (SELECT COUNT(*) FROM posts WHERE user_id = :u2 AND type = 'capsule') AS capsules,
              (SELECT COUNT(*) FROM posts WHERE user_id = :u3 AND type = 'futur') AS futur,
              (SELECT COUNT(*) FROM support_groups WHERE statut = 'actif') AS groups_count");
        $c->execute(['u1' => $uid, 'u2' => $uid, 'u3' => $uid]);
        $counts = $c->fetch(PDO::FETCH_ASSOC);
        $moods = WellbeingModel::MOODS;
        require __DIR__ . '/../views/frontoffice/support/space.php';
    }

    public function moodSave(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_space');
        $mood = filter_var($_POST['mood'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        $note = is_string($_POST['note'] ?? null) ? trim(strip_tags($_POST['note'])) : '';
        if ($mood === false) {
            if ($this->live()) { $this->answer(false, 'Choose how you feel today.'); }
            flash('error', 'Choose how you feel today.');
            redirect('support_space');
        }
        if (mb_strlen($note) > 280) {
            if ($this->live()) { $this->answer(false, 'Your note can be 280 characters at most.'); }
            flash('error', 'Your note can be 280 characters at most.');
            redirect('support_space');
        }
        $this->model->saveMood($this->me(), $mood, $note);
        $this->log('mood_checkin');
        $thanks = $mood <= 2
            ? 'Thank you for telling us. Hard days pass: the calm corner and the groups are here for you.'
            : 'Mood saved. Thank you for checking in today.';
        if ($this->live()) { $this->answer(true, $thanks, ['mood' => $mood]); }
        flash('success', $thanks);
        redirect('support_space');
    }

    /** Name and look of the companion. */
    public function companionSave(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_space');
        $companion = CompanionStore::clean($_POST);
        $saved = $companion !== null && (new CompanionStore())->save($this->me(), $companion);
        $text = $companion === null ? 'Choose a name of 1 to 16 letters or numbers.' : ($saved ? 'Saved.' : 'This could not be saved. Please try again.');
        if ($this->live()) { $this->answer($saved, $text, ['companion' => $companion]); }
        flash($saved ? 'success' : 'error', $text);
        redirect('support_space');
    }

    public function moodClear(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_space');
        $this->model->deleteMoodHistory($this->me());
        $this->log('mood_clear');
        flash('success', 'Your mood history was deleted.');
        redirect('support_space');
    }

    /** The calm corner: breathing guide, grounding exercise and help lines. */
    public function calm(): void
    {
        UserController::requireAuth();
        require __DIR__ . '/../views/frontoffice/support/calm.php';
    }

    /** Toggles a supportive reaction on a group message, then goes back to the message. */
    public function react(): void
    {
        UserController::requireAuth();
        $this->requirePost('support_groups');
        $postId = (int) ($_POST['id'] ?? 0);
        $kind = is_string($_POST['kind'] ?? null) ? $_POST['kind'] : '';
        $groupId = $postId > 0 ? $this->model->canReact($postId) : null;
        if ($groupId === null || !isset(WellbeingModel::REACTIONS[$kind])) {
            flash('error', 'This message can no longer receive reactions.');
            redirect('support_groups');
        }
        $this->model->toggleReaction($postId, $this->me(), $kind);
        $page = max(1, (int) ($_POST['page'] ?? 1));
        header('Location: index.php?action=support_group&id=' . $groupId . ($page > 1 ? '&page=' . $page : '') . '#post-' . $postId);
        exit;
    }

    public function adminStats(): void
    {
        UserController::requireRole('admin');
        $stats = $this->model->adminStats();
        $moods = WellbeingModel::MOODS;
        $reactionLabels = WellbeingModel::REACTIONS;
        try {
            $lettersCount = (int) Database::getConnexion()->query('SELECT COUNT(*) FROM support_letters')->fetchColumn();
        } catch (PDOException) {
            $lettersCount = 0;
        }
        $pendingPros = (int) Database::getConnexion()->query("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0")->fetchColumn();
        require __DIR__ . '/../views/backoffice/support/wellbeing.php';
    }
}
