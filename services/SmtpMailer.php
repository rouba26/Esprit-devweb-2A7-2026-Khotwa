<?php
declare(strict_types=1);

/** Sends one plain text email through an SMTP account. Throws RuntimeException when it does not work. */
final class SmtpMailer
{
    /** @var resource|null */
    private $s = null;

    public function __construct(private array $c)
    {
        // a pasted app password often brings spaces or a line break with it
        $this->c['password'] = preg_replace('/[\s\x{00A0}]+/u', '', (string) ($c['password'] ?? '')) ?? '';
    }

    public function ready(): bool { return !empty($this->c['to']) && !empty($this->c['host']) && (!empty($this->c['password']) || $this->isLocal()); }

    public function send(string $subject, string $body, string $replyTo): void
    {
        $from = $this->c['username'] ?: $this->c['to']; $to = $this->c['to'];
        foreach ([$from, $to, $replyTo] as $a) { if (!filter_var($a, FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('Invalid address'); } }
        try {
            $this->open();
            if (!empty($this->c['password'])) {
                $this->ask('AUTH LOGIN', 334); $this->ask(base64_encode($this->c['username']), 334); $this->ask(base64_encode($this->c['password']), 235);
            }
            $this->ask("MAIL FROM:<$from>", 250); $this->ask("RCPT TO:<$to>", 250); $this->ask('DATA', 354);
            $head = ['Date: ' . date('r'), "From: KHOTWA <$from>", "To: <$to>", "Reply-To: <$replyTo>", 'Subject: ' . mb_encode_mimeheader(preg_replace('/[\r\n]+/', ' ', $subject), 'UTF-8', 'B', "\r\n"),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@khotwa.local>', 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64'];
            $this->ask(implode("\r\n", $head) . "\r\n\r\n" . chunk_split(base64_encode($body)) . '.', 250);
            fwrite($this->s, "QUIT\r\n");
        } finally { if ($this->s) { fclose($this->s); $this->s = null; } }
    }

    /** Connection only, to check the settings */
    public function check(): bool { try { $this->open(); fwrite($this->s, "QUIT\r\n"); return true; } finally { if ($this->s) { fclose($this->s); $this->s = null; } } }

    private function isLocal(): bool { return in_array($this->c['host'] ?? '', ['127.0.0.1', 'localhost'], true) && ($this->c['secure'] ?? '') === 'none'; }

    private function open(): void
    {
        $h = $this->c['host']; $mode = $this->c['secure'] ?? 'tls';
        if ($mode === 'none' && !$this->isLocal()) { throw new RuntimeException('Unencrypted sending is only allowed on this computer'); }
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $h, 'SNI_enabled' => true]]);
        $this->s = @stream_socket_client(($mode === 'ssl' ? 'ssl' : 'tcp') . "://$h:" . (int) $this->c['port'], $n, $m, 8, STREAM_CLIENT_CONNECT, $ctx) ?: null;
        if (!$this->s) { throw new RuntimeException("No connection to the mail server ($n)"); }
        stream_set_timeout($this->s, 10); $this->ask(null, 220); $this->ask('EHLO khotwa.local', 250);
        if ($mode === 'tls') {
            $this->ask('STARTTLS', 220);
            if (@stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT) !== true) { throw new RuntimeException('Secure connection refused'); }
            $this->ask('EHLO khotwa.local', 250);
        }
    }

    private function ask(?string $line, int $want): void
    {
        if ($line !== null) { fwrite($this->s, $line . "\r\n"); }
        do { $r = fgets($this->s, 1024); } while ($r !== false && ($r[3] ?? ' ') === '-');
        if ($r === false || (int) substr($r, 0, 3) !== $want) { throw new RuntimeException('Mail server answered ' . ($r === false ? 'nothing' : (int) substr($r, 0, 3)) . ", expected $want"); }
    }
}
