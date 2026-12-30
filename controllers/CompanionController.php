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
}
