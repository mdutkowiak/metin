<?php
function send_mail(string $to, string $subject, string $body): bool {
    $from = cfg('mail_from');
    if (preg_match('/[\r\n]/', $to)) return false;
    $name = mb_encode_mimeheader(setting('server_name'), 'UTF-8', 'B', "\r\n");
    $subj = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");
    $head = ["From: $name <$from>", 'MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64'];
    $data = chunk_split(base64_encode($body));
    if (cfg('mail_method') !== 'smtp') return @mail($to, $subj, $data, implode("\r\n", $head));
    try { smtp_send($from, $to, implode("\r\n", array_merge($head, ["To: <$to>", "Subject: $subj", 'Date: ' . date('r'),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (explode('@', $from)[1] ?? 'localhost') . '>'])) . "\r\n\r\n" . $data); return true; }
    catch (Throwable $e) { error_log('SMTP: ' . $e->getMessage()); return false; }
}
function smtp_send(string $from, string $to, string $msg): void {
    $port = (int)cfg('smtp_port'); $host = cfg('smtp_host');
    $s = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "$host:$port", $en, $es, 12);
    if (!$s) throw new RuntimeException("brak połączenia: $es");
    stream_set_timeout($s, 12);
    $say = function (?string $c, int $want) use ($s): string {
        if ($c !== null) fwrite($s, $c . "\r\n");
        $r = ''; while (($l = fgets($s, 1024)) !== false) { $r .= $l; if (($l[3] ?? ' ') === ' ') break; }
        if ((int)$r !== $want) throw new RuntimeException('odpowiedź serwera: ' . trim($r));
        return $r;
    };
    $say(null, 220); $ehlo = $say('EHLO metin', 250);
    if ($port !== 465 && stripos($ehlo, 'STARTTLS') !== false) {
        $say('STARTTLS', 220);
        if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('nieudane TLS');
        $say('EHLO metin', 250); $tls = true;
    }
    if (cfg('smtp_user') !== '') {
        if ($port !== 465 && empty($tls)) throw new RuntimeException('serwer nie obsługuje szyfrowania, hasło nie zostało wysłane');
        $say('AUTH LOGIN', 334); $say(base64_encode(cfg('smtp_user')), 334); $say(base64_encode(cfg('smtp_pass')), 235);
    }
    $say("MAIL FROM:<$from>", 250); $say("RCPT TO:<$to>", 250); $say('DATA', 354);
    $say(preg_replace('/^\./m', '..', rtrim($msg)) . "\r\n.", 250); fwrite($s, "QUIT\r\n"); fclose($s);
}
