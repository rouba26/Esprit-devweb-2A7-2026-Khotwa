<?php
declare(strict_types=1);
require_once __DIR__ . '/../models/LocalAiClient.php';
require_once __DIR__ . '/../models/CrisisGuard.php';
require_once __DIR__ . '/../models/CompanionProfile.php';

/** A supportive conversation with the local Qwen model. The conversation lives in the session only. */
class CompanionController extends OrientationBase
{
    private const MAX = 1000;

    private function state(): array
    {
        $s = $_SESSION['so_companion'] ?? [];
        if (($s['uid'] ?? null) !== $this->me()) { $s = []; }   // never another member's conversation
        return $s + ['uid' => $this->me(), 'history' => [], 'share' => false, 'last' => '', 'crisis' => false, 'problem' => '', 'at' => 0];
    }

    public function show(): void
    {
        $this->requireMember();
        $s = $this->state();
        $this->render('frontoffice/smart-orientation/companion', ['chat' => $s, 'profile' => CompanionProfile::of($this->db, $this->me())]);
    }

    public function send(): void
    {
        $this->requireMember();
        $this->requirePost('so_companion');
        $s = $this->state();
        $text = $this->post('message');
        if ($text === '' || mb_strlen($text) > self::MAX) { flash('error', 'Write a message of 1000 characters at most.'); redirect('so_companion'); }
        if (time() - $s['at'] < 3) { flash('error', 'Wait a few seconds before sending again.'); redirect('so_companion'); }
        $s['share'] = isset($_POST['share']);
        $s['at'] = time();
        $s['problem'] = '';
        $s['crisis'] = CrisisGuard::check($text);
        $s['last'] = $text;
        if (!$s['crisis']) {   // a message about danger is never given to the model: a person must answer it
            $history = array_slice([...$s['history'], ['role' => 'user', 'content' => $text]], -9);
            $payload = ['messages' => $history, 'language' => class_exists('I18n') ? (string) ($_COOKIE['khotwa_lang'] ?? 'en') : 'en'];
            $profile = $s['share'] ? CompanionProfile::of($this->db, $this->me()) : [];
            if ($profile) { $payload['profile'] = $profile; }
            session_write_close();             // the model can take a while: do not freeze the other pages
            set_time_limit(200);
            $r = LocalAiClient::post('/chat', $payload, 180.0);
            session_start();
            if (!empty($r['blocked'])) {
                $s['problem'] = 'blocked';
            } elseif (empty($r['reply'])) {
                $s['problem'] = 'offline';
            } else {
                $s['history'] = array_slice([...$history, ['role' => 'assistant', 'content' => mb_substr((string) $r['reply'], 0, 2000)]], -10);
                $s['last'] = '';
            }
        }
        $_SESSION['so_companion'] = $s;
        redirect('so_companion');
    }

    public function clear(): void
    {
        $this->requireMember();
        $this->requirePost('so_companion');
        unset($_SESSION['so_companion']);
        redirect('so_companion');
    }

    /** Backend-generated greeting with the current user's name (never leaks another user's data). */
    public static function greeting(): string
    {
        $name = !empty($_SESSION['user_id']) ? trim((string) ($_SESSION['username'] ?? '')) : '';
        $who = $name !== '' ? $name : 'there';
        return "Hello {$who}, I am SELYA, your personal psy, and I am here to help you in your journey. Let's talk about how do you feel today.";
    }

    private function jsonOut(array $data, int $status = 200): void
    {
        while (ob_get_level() > 0) { ob_end_clean(); }
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** JSON API for the global floating chat bubble. */
    public function apiSend(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->jsonOut(['ok' => false, 'error' => 'method'], 405);
        }
        if (!UserController::checkCsrf()) {
            $this->jsonOut(['ok' => false, 'error' => 'csrf'], 403);
        }
        $raw = (string) ($_POST['message'] ?? '');
        $text = trim($raw);
        if ($text === '' || mb_strlen($text) > self::MAX) {
            $this->jsonOut(['ok' => false, 'error' => 'length'], 400);
        }

        $uid = !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
        $s = $_SESSION['so_companion_widget'] ?? [];
        if (($s['uid'] ?? -1) !== $uid) {
            $s = ['uid' => $uid, 'history' => [], 'at' => 0];
        }
        if (time() - (int) ($s['at'] ?? 0) < 2) {
            $this->jsonOut(['ok' => false, 'error' => 'rate'], 429);
        }
        $s['at'] = time();

        if (CrisisGuard::check($text)) {
            $_SESSION['so_companion_widget'] = $s;
            $this->jsonOut([
                'ok' => true,
                'crisis' => true,
                'blocked' => false,
                'reply' => 'You matter, and you do not have to stay alone with this. If you are in danger right now, please call SAMU 190 immediately and stay near someone you trust.',
            ]);
        }

        $history = array_slice([...($s['history'] ?? []), ['role' => 'user', 'content' => $text]], -10);
        $payload = [
            'messages' => $history,
            'language' => class_exists('I18n') ? (string) ($_COOKIE['khotwa_lang'] ?? 'en') : 'en',
        ];
        // Confidentiality: only load assessments for the currently authenticated user's own session ID.
        if ($uid > 0) {
            $profile = CompanionProfile::of($this->db, $uid);
            $userName = trim((string) ($_SESSION['username'] ?? ''));
            if ($userName !== '') { $profile['user_name'] = $userName; }
            if ($profile) { $payload['profile'] = $profile; }
        }

        $_SESSION['so_companion_widget'] = $s;
        session_write_close();
        set_time_limit(200);
        $r = LocalAiClient::post('/chat', $payload, 180.0);
        session_start();

        if (!empty($r['blocked'])) {
            $this->jsonOut([
                'ok' => true,
                'crisis' => false,
                'blocked' => true,
                'reply' => 'I cannot answer that here. A doctor or pharmacist is the right person for this question.',
            ]);
        }
        if (empty($r['reply'])) {
            $this->jsonOut([
                'ok' => false,
                'error' => 'offline',
                'reply' => 'The AI assistant cannot answer right now. Please try again in a moment, or visit the Medical Network.',
            ], 503);
        }

        $reply = mb_substr((string) $r['reply'], 0, 2000);
        $s['history'] = array_slice([...$history, ['role' => 'assistant', 'content' => $reply]], -10);
        $_SESSION['so_companion_widget'] = $s;
        $this->jsonOut(['ok' => true, 'crisis' => false, 'blocked' => false, 'reply' => $reply]);
    }

    /** Clears the floating chat bubble's session history. */
    public function apiClear(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->jsonOut(['ok' => false, 'error' => 'method'], 405);
        }
        if (!UserController::checkCsrf()) {
            $this->jsonOut(['ok' => false, 'error' => 'csrf'], 403);
        }
        unset($_SESSION['so_companion_widget']);
        $this->jsonOut(['ok' => true, 'greeting' => self::greeting()]);
    }
}
