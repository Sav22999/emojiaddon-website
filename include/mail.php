<?php
/**
 * Sends the notifications of the site (plain text, to the owner only: nobody outside can choose the recipient).
 *
 * Configuration in include/credentials.php:
 *   $mail_mode = "smtp" | "mail" | "log" | "off"
 *     smtp  through the SMTP account below (recommended)
 *     mail  PHP's mail(), when the hosting allows it
 *     log   writes the message in data/mail.log instead of sending it (local development)
 *   $smtp_host, $smtp_port (465 = SSL, 587 = STARTTLS), $smtp_username, $smtp_password, $smtp_from, $smtp_from_name
 */

declare(strict_types=1);

function mail_config(): array
{
    $mode = config('mail_mode');
    return [
        'mode' => in_array($mode, ['smtp', 'mail', 'log'], true) ? $mode : 'off',
        'host' => config('smtp_host'),
        'port' => (int)config('smtp_port'),
        'user' => config('smtp_user'),
        'pass' => config('smtp_pass'),
        'from' => config('smtp_from'),
        'from_name' => config('smtp_from_name'),
    ];
}

function mail_ready(): bool
{
    $config = mail_config();
    return match ($config['mode']) {
        'smtp' => $config['host'] !== '' && $config['from'] !== '',
        'mail' => $config['from'] !== '',
        'log' => true,
        default => false,
    };
}

/** Sends a plain-text message. Returns true when it was handed over; never throws. */
function send_mail(string $to, string $subject, string $text): bool
{
    $config = mail_config();
    $to = trim($to);
    if (!mail_ready() || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $subject = trim(preg_replace('/[\r\n\0]+/', ' ', $subject) ?? '');
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $from = $config['from'];
    $fromName = trim(preg_replace('/[\r\n\0"<>]+/', ' ', $config['from_name']) ?? '');

    if ($config['mode'] === 'log') {
        $file = EA_ROOT . '/data/mail.log';
        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0755, true);
        }
        return @file_put_contents($file, '--- ' . gmdate('c') . "\nTo: $to\nSubject: $subject\n\n$text\n\n", FILE_APPEND | LOCK_EX) !== false;
    }

    $headers = [
        'From: ' . mb_encode_mimeheader($fromName, 'UTF-8') . " <$from>",
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Auto-Submitted: auto-generated',
        'X-Mailer: emojiaddon.com',
    ];
    $encodedSubject = mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n");
    $body = rtrim(chunk_split(base64_encode($text), 76, "\r\n"));

    try {
        if ($config['mode'] === 'mail') {
            return @mail($to, $encodedSubject, $body, implode("\r\n", $headers), '-f' . $from);
        }
        return smtp_send($config, $to, $encodedSubject, $headers, $body);
    } catch (Throwable $e) {
        error_log('emojiaddon mail: ' . $e->getMessage());
        return false;
    }
}

/** A small SMTP client: implicit TLS (465) or STARTTLS (587), AUTH LOGIN. */
function smtp_send(array $config, string $to, string $subject, array $headers, string $body): bool
{
    $implicit = $config['port'] === 465;
    $socket = @stream_socket_client(($implicit ? 'ssl://' : 'tcp://') . $config['host'] . ':' . $config['port'], $errno, $error, 12);
    if (!$socket) {
        throw new RuntimeException("SMTP connection failed: $error");
    }
    stream_set_timeout($socket, 15);

    $read = static function () use ($socket): string {
        $reply = '';
        while (($line = fgets($socket, 600)) !== false) {
            $reply .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $reply;
    };
    $command = static function (string $line, array $expect) use ($socket, $read): string {
        fwrite($socket, $line . "\r\n");
        $reply = $read();
        if (!in_array((int)substr($reply, 0, 3), $expect, true)) {
            throw new RuntimeException('SMTP said: ' . trim($reply));
        }
        return $reply;
    };

    try {
        if ((int)substr($read(), 0, 3) !== 220) {
            throw new RuntimeException('SMTP server did not greet');
        }
        $name = preg_replace('/[^a-z0-9.-]/i', '', (string)(parse_url(config('site_url'), PHP_URL_HOST) ?: 'localhost'));
        $command('EHLO ' . $name, [250]);
        if (!$implicit) {
            $command('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('STARTTLS failed');
            }
            $command('EHLO ' . $name, [250]);
        }
        if ($config['user'] !== '') {
            $command('AUTH LOGIN', [334]);
            $command(base64_encode($config['user']), [334]);
            $command(base64_encode($config['pass']), [235]);
        }
        $command('MAIL FROM:<' . $config['from'] . '>', [250]);
        $command('RCPT TO:<' . $to . '>', [250, 251]);
        $command('DATA', [354]);
        $message = implode("\r\n", array_merge($headers, [
            'To: <' . $to . '>',
            'Subject: ' . $subject,
            'Date: ' . gmdate('D, d M Y H:i:s') . ' +0000',
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $name . '>',
        ])) . "\r\n\r\n" . $body;
        // a line with a single dot would end the message
        $message = preg_replace('/^\./m', '..', $message);
        $command($message . "\r\n.", [250]);
        fwrite($socket, "QUIT\r\n");
        return true;
    } finally {
        fclose($socket);
    }
}
