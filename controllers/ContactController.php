<?php
declare(strict_types=1);
include_once __DIR__ . '/../services/SmtpMailer.php';

/** Contact page: visitors and members write to the team. The address stays in config/mail.php. */
final class ContactController
{
    private const MAX = 2000, PER_HOUR = 5;
    private string $store = __DIR__ . '/../storage/';

    /** What the page needs: the values typed, the errors, and the address of a message just received */
    public function page(): array
    {
        $v = ['name' => '', 'email' => '', 'message' => '', 'errors' => [], 'sent' => null, 'max' => self::MAX];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') { return $this->receive($v); }
        if (isset($_SESSION['contact_sent'])) { $v['sent'] = $_SESSION['contact_sent']; unset($_SESSION['contact_sent']); }
        $v['email'] = $this->memberEmail();
        return $v;
    }

    private function receive(array $v): array
    {
        $text = fn(string $k): string => is_string($_POST[$k] ?? null) && mb_check_encoding($_POST[$k], 'UTF-8') ? trim($_POST[$k]) : '';
        $v['name'] = mb_substr(preg_replace('/\s+/u', ' ', $text('name')), 0, 80); $v['email'] = $text('email'); $v['message'] = str_replace("\r\n", "\n", $text('message'));
        if (!UserController::checkCsrf()) { $v['errors']['form'] = 'This page was open for too long. Your words are still here: please send again.'; return $v; }
        if ($text('website') !== '') { $this->done($v['email']); } // a field people cannot see: only robots fill it
        if (mb_strlen($v['message']) < 5) { $v['errors']['message'] = 'Write a few words first.'; }
        elseif (mb_strlen($v['message']) > self::MAX) { $v['errors']['message'] = 'Your message is too long. Keep it under ' . self::MAX . ' characters.'; }
        if (strlen($v['email']) > 150 || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) { $v['errors']['email'] = 'Enter a valid email address, so we can answer you.'; }
        if ($v['errors']) { return $v; }
        if (!$this->allowed()) { $v['errors']['form'] = 'You have sent several messages already. Please try again in an hour.'; return $v; }

        $body = ($v['name'] !== '' ? "Name: {$v['name']}\n" : '') . "Email: {$v['email']}\nSent: " . date('j F Y, H:i') . "\n\n{$v['message']}\n";
        if (!$this->mail('KHOTWA contact: ' . ($v['name'] ?: $v['email']), $body, $v['email']) && !$this->keep($body)) { $v['errors']['form'] = 'Your message could not be sent. Please try again later.'; return $v; }
        $this->done($v['email']);
    }

    private function mail(string $subject, string $body, string $replyTo): bool
    {
        $f = __DIR__ . '/../config/mail.php'; $m = new SmtpMailer(is_file($f) ? require $f : []);
        if (!$m->ready()) { return false; }
        try { $m->send($subject, $body, $replyTo); return true; }
        catch (Throwable $e) { @file_put_contents($this->store . 'contact-errors.log', '[' . date('Y-m-d H:i:s') . '] ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX); return false; }
    }

    /** No mail account yet, or the server refused: the message waits in a private file, nothing is lost */
    private function keep(string $body): bool { return @file_put_contents($this->store . 'contact-messages.log', $body . str_repeat('-', 60) . "\n", FILE_APPEND | LOCK_EX) !== false; }

    /** A few messages an hour for each connection. Only a scrambled mark of the address is kept, for one hour */
    private function allowed(): bool
    {
        $h = @fopen($this->store . 'contact-rate.log', 'c+'); if (!$h) { return true; }
        flock($h, LOCK_EX); $all = json_decode((string) stream_get_contents($h), true) ?: []; $now = time();
        $all = array_values(array_filter($all, fn($r) => $r[1] > $now - 3600)); $me = substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . __DIR__), 0, 16);
        $ok = count(array_filter($all, fn($r) => $r[0] === $me)) < self::PER_HOUR; if ($ok) { $all[] = [$me, $now]; }
        rewind($h); ftruncate($h, 0); fwrite($h, json_encode($all)); flock($h, LOCK_UN); fclose($h);
        return $ok;
    }

    private function memberEmail(): string
    {
        if (empty($_SESSION['user_id'])) { return ''; }
        $q = Database::getConnexion()->prepare('SELECT email FROM users WHERE id = ?'); $q->execute([$_SESSION['user_id']]);
        return (string) $q->fetchColumn();
    }

    private function done(string $email): never { $_SESSION['contact_sent'] = $email; header('Location: index.php?action=info&page=contact#write'); exit; }
}
