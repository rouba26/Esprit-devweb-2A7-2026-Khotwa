<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/RecoveryTwinService.php';
require_once __DIR__ . '/../models/RecoveryAnomalyService.php';
require_once __DIR__ . '/../models/RecoverySimulatorService.php';
require_once __DIR__ . '/../models/RecoveryGraphService.php';
require_once __DIR__ . '/../models/JournalIntelService.php';
require_once __DIR__ . '/UserController.php';

/**
 * Recovery Journey Extension · Recovery Lab Controller.
 * Independent read-only analytics & AI workbench; never mutates existing M3 tables.
 */
class RecoveryLabController
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function uid(): int
    {
        return (int) $_SESSION['user_id'];
    }

    private function json(array $payload, int $status = 200): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function index(): void
    {
        UserController::requireAuth();
        $uid = $this->uid();

        $twin = (new RecoveryTwinService($this->db))->build($uid);
        $anomalies = (new RecoveryAnomalyService($this->db))->detect($uid);
        $simSvc = new RecoverySimulatorService($this->db);
        $goals = $simSvc->getUserGoals($uid);
        $selectedGoalId = $goals ? (int) $goals[0]['id'] : 0;
        $simulation = $selectedGoalId > 0 ? $simSvc->simulate($uid, $selectedGoalId, ['horizon' => 30, 'slip_prob' => 0.14, 'boost' => 1.0]) : null;
        $graph = (new RecoveryGraphService($this->db))->build($uid);
        $journal = (new JournalIntelService($this->db))->summarize($uid);

        $pageTitle = 'Recovery Lab';
        require __DIR__ . '/../views/frontoffice/recovery/lab.php';
    }

    public function simulate(): void
    {
        UserController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) {
            $this->json(['ok' => false, 'error' => 'Invalid request or expired security token.'], 403);
        }
        $goalId = (int) ($_POST['goal_id'] ?? 0);
        if ($goalId <= 0) {
            $this->json(['ok' => false, 'error' => 'Select a goal first.'], 422);
        }
        $res = (new RecoverySimulatorService($this->db))->simulate($this->uid(), $goalId, [
            'horizon'   => $_POST['horizon'] ?? 30,
            'slip_prob' => $_POST['slip_prob'] ?? 0.14,
            'boost'     => $_POST['boost'] ?? 1.0,
        ]);
        $this->json($res, !empty($res['ok']) ? 200 : 422);
    }

    public function analyze(): void
    {
        UserController::requireAuth();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !UserController::checkCsrf()) {
            $this->json(['ok' => false, 'error' => 'Invalid request or expired security token.'], 403);
        }
        $text = is_string($_POST['text'] ?? null) ? $_POST['text'] : '';
        $res = (new JournalIntelService($this->db))->analyzeText($text);
        $this->json($res, !empty($res['ok']) ? 200 : 422);
    }
}
