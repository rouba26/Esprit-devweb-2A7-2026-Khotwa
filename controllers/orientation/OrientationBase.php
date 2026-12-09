<?php
declare(strict_types=1);

// Parent class of the Smart Orientation controllers
// (AssessmentController, QuestionController and OrientationAdminController extend it)
class OrientationBase
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // Id of the connected user
    protected function me(): int
    {
        return (int) $_SESSION['user_id'];
    }

    // Was the form sent?
    protected function isPost(): bool
    {
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            return true;
        }
        return false;
    }

    // Checks the security token of the form
    protected function csrfOk(): bool
    {
        if (!isset($_POST['csrf_token']) || !is_string($_POST['csrf_token'])) {
            return false;
        }
        if (empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
    }

    // The page only accepts a form with a good token, otherwise go back
    protected function requirePost(string $backTo, array $params = []): void
    {
        if (!$this->isPost() || !$this->csrfOk()) {
            flash('error', 'Requête invalide ou jeton de sécurité expiré.');
            redirect($backTo, $params);
        }
    }

    // Value from the form (trimmed), or '' if missing
    protected function post(string $key): string
    {
        if (isset($_POST[$key]) && is_string($_POST[$key])) {
            return trim($_POST[$key]);
        }
        return '';
    }

    // Value from the URL (trimmed), or '' if missing
    protected function get(string $key): string
    {
        if (isset($_GET[$key]) && is_string($_GET[$key])) {
            return trim($_GET[$key]);
        }
        return '';
    }

    // Positive number from the URL (or from the form if $fromPost is true), 0 if not valid
    protected function intParam(string $key, bool $fromPost = false): int
    {
        $value = null;
        if ($fromPost) {
            if (isset($_POST[$key])) {
                $value = $_POST[$key];
            }
        } else {
            if (isset($_GET[$key])) {
                $value = $_GET[$key];
            }
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }
        return 0;
    }

    // Shows a view; each key of $data becomes a variable in the view
    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        include __DIR__ . '/../../views/' . $view . '.php';
    }

    // Saves an action in the logs table
    protected function log(?int $userId, string $action, string $details = ''): void
    {
        $ip = '';
        if (isset($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }
        $stmt = $this->db->prepare('INSERT INTO logs (user_id, action, details, ip) VALUES (:u, :a, :d, :ip)');
        $stmt->execute(['u' => $userId, 'a' => $action, 'd' => mb_substr($details, 0, 255), 'ip' => $ip]);
    }

    // Only normal users (not admins) can use Smart Orientation
    protected function requireMember(): void
    {
        UserController::requireAuth();
        if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
            flash('warning', 'L\'espace Smart Orientation est personnel : utilise le Back Office pour l\'administration.');
            redirect('admin_so');
        }
    }
}
