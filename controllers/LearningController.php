<?php
/**
 * M5 · Prevention & Education — "My learning" (progress, badges, saved lessons),
 * finish / save toggles, the myth or fact of the day, and their back-office pages.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/LearningModel.php';
require_once __DIR__ . '/UserController.php';

class LearningController
{
    private LearningModel $model;

    public function __construct()
    {
        $this->model = new LearningModel();
    }

    private function me(): int { return (int) $_SESSION['user_id']; }

    private function postOk(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST' && UserController::checkCsrf();
    }

    /** Goes back to a safe page inside the Academy (the lesson, the catalogue or My learning). */
    private function back(int $lessonId): void
    {
        $to = is_string($_POST['back'] ?? null) ? $_POST['back'] : '';
        if ($to === 'lesson' && $lessonId > 0) { redirect('lesson', ['id' => $lessonId]); }
        if ($to === 'progress') { redirect('academy_progress'); }
        redirect('academy');
    }

    public function progress(): void
    {
        UserController::requireAuth();
        $uid = $this->me();
        $summary  = $this->model->summary($uid);
        $badges   = LearningModel::badges($summary);
        $saved    = $this->model->savedLessons($uid);
        $finished = $this->model->finishedLessons($uid);
        $attempts = $this->model->attempts($uid, 15);
        $myth     = $this->model->mythOfDay($uid);
        require __DIR__ . '/../views/frontoffice/education/progress.php';
    }

    public function toggleFinished(): void
    {
        UserController::requireAuth();
        $lessonId = (int) ($_POST['id'] ?? 0);
        if (!$this->postOk() || !$this->model->isPublished($lessonId)) { flash('error', 'Invalid request.'); redirect('academy'); }
        $added = $this->model->toggleFinished($this->me(), $lessonId);
        flash('success', $added ? 'Lesson marked as finished. Well done!' : 'Lesson marked as not finished.');
        $this->back($lessonId);
    }

    public function toggleSaved(): void
    {
        UserController::requireAuth();
        $lessonId = (int) ($_POST['id'] ?? 0);
        if (!$this->postOk() || !$this->model->isPublished($lessonId)) { flash('error', 'Invalid request.'); redirect('academy'); }
        $added = $this->model->toggleSaved($this->me(), $lessonId);
        flash('success', $added ? 'Saved for later. Find it in My learning.' : 'Removed from your saved lessons.');
        $this->back($lessonId);
    }

    public function answerMyth(): void
    {
        UserController::requireAuth();
        $answer = $_POST['answer'] ?? '';
        if (!$this->postOk() || !in_array($answer, ['fact', 'myth'], true)) { flash('error', 'Invalid request.'); redirect('academy'); }
        $res = $this->model->answerMyth($this->me(), (int) ($_POST['id'] ?? 0), $answer === 'fact');
        if ($res === null) {
            flash('warning', 'You already answered today. A new statement comes tomorrow.');
        } else {
            flash($res['correct'] ? 'success' : 'warning', $res['correct'] ? 'Right answer! The explanation is below.' : 'Not quite. Read the explanation below.');
        }
        redirect(($_POST['back'] ?? '') === 'progress' ? 'academy_progress' : 'academy', []);
    }

    // ---------- back office ----------

    private function renderBack(string $view, array $data): void
    {
        $data['pendingPros'] = (int) Database::getConnexion()->query("SELECT COUNT(*) FROM users WHERE role = 'professional' AND valide = 0")->fetchColumn();
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../views/backoffice/education/' . $view . '.php';
    }

    public function adminMyths(): void
    {
        UserController::requireRole('admin');
        $edit = null; $errors = []; $old = null;
        $id = (int) ($_GET['id'] ?? 0);
        if ($id > 0) {
            $edit = $this->model->findMyth($id);
            if (!$edit) { flash('error', 'Statement not found.'); redirect('admin_myths'); }
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!UserController::checkCsrf()) { flash('error', 'This page expired. Please try again.'); redirect('admin_myths'); }
            $old = [
                'statement'   => trim((string) ($_POST['statement'] ?? '')),
                'explanation' => trim((string) ($_POST['explanation'] ?? '')),
                'is_fact'     => ($_POST['is_fact'] ?? '') === '1' ? 1 : (($_POST['is_fact'] ?? '') === '0' ? 0 : -1),
                'categorie'   => (string) ($_POST['categorie'] ?? ''),
                'actif'       => !empty($_POST['actif']) ? 1 : 0,
            ];
            $len = mb_strlen($old['statement']);
            if ($len < 10 || $len > 255) { $errors[] = 'Statement: 10 to 255 characters.'; }
            $len = mb_strlen($old['explanation']);
            if ($len < 20 || $len > 600) { $errors[] = 'Explanation: 20 to 600 characters.'; }
            if ($old['is_fact'] === -1) { $errors[] = 'Say if it is a myth or a fact.'; }
            if (!isset(LESSON_CATEGORIES[$old['categorie']])) { $errors[] = 'Choose a topic.'; }
            if (!$errors && $this->model->statementExists($old['statement'], $edit ? (int) $edit['id'] : null)) { $errors[] = 'This statement already exists.'; }
            if (!$errors) {
                $this->model->saveMyth($edit ? (int) $edit['id'] : null, $old);
                flash('success', $edit ? 'Statement saved.' : 'Statement added.');
                redirect('admin_myths');
            }
        }
        $this->renderBack('myths', ['myths' => $this->model->allMyths(), 'edit' => $edit, 'errors' => $errors, 'old' => $old]);
    }

    public function adminMythToggle(): void
    {
        UserController::requireRole('admin');
        if (!$this->postOk()) { flash('error', 'This page expired. Please try again.'); redirect('admin_myths'); }
        $this->model->toggleMyth((int) ($_POST['id'] ?? 0));
        flash('success', 'Statement updated.');
        redirect('admin_myths');
    }

    public function adminMythDelete(): void
    {
        UserController::requireRole('admin');
        if (!$this->postOk()) { flash('error', 'This page expired. Please try again.'); redirect('admin_myths'); }
        $this->model->deleteMyth((int) ($_POST['id'] ?? 0));
        flash('success', 'Statement deleted.');
        redirect('admin_myths');
    }

    public function adminStats(): void
    {
        UserController::requireRole('admin');
        $this->renderBack('learning_stats', ['stats' => $this->model->adminStats()]);
    }
}
