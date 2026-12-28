<?php
// backend/src/Mailer.php
// Dependency-free SMTP mailer (TLS/SSL + AUTH LOGIN) with local file spool fallback.

declare(strict_types=1);

namespace App;

class Mailer
{
    /**
     * @return array{sent: bool, transport: string}
     */
    public static function send(string $to, string $subject, string $textBody, string $htmlBody = ''): array
    {
        $to = trim($to);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['sent' => false, 'transport' => 'invalid_recipient'];
        }

        if (self::isSmtpConfigured()) {
            try {
                self::sendViaSmtp($to, $subject, $textBody, $htmlBody);
                self::writeSpool($to, $subject, $textBody, $htmlBody, 'smtp');
                return ['sent' => true, 'transport' => 'smtp'];
            } catch (\Throwable $e) {
                error_log('LvlUp SMTP delivery failed: ' . $e->getMessage());
            }
        }

        // SMTP not configured or delivery failed: store message in local spool so links are never lost.
        self::writeSpool($to, $subject, $textBody, $htmlBody, 'spool');
        return ['sent' => false, 'transport' => 'spool'];
    }

    public static function isSmtpConfigured(): bool
    {
        $host = (string) self::env('MAIL_HOST', '');
        return trim($host) !== '';
    }

    private static function env(string $key, string $default = ''): string
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return ($val !== false && $val !== null && $val !== '') ? (string) $val : $default;
    }

    private static function sendViaSmtp(string $to, string $subject, string $textBody, string $htmlBody): void
    {
        $host = self::env('MAIL_HOST');
        $encryption = strtolower(self::env('MAIL_ENCRYPTION', 'tls'));
        $port = (int) self::env('MAIL_PORT', $encryption === 'ssl' ? '465' : '587');
        $user = self::env('MAIL_USER');
        $pass = self::env('MAIL_PASS');

        $from = self::env('MAIL_FROM', '');
        // Many providers (e.g. Gmail) reject envelope From domains that don't match the account.
        if ($from === '' || !filter_var($from, FILTER_VALIDATE_EMAIL) || str_ends_with($from, '.local') || str_ends_with($from, '.test')) {
            $from = $user !== '' ? $user : $from;
        }
        $fromName = self::env('MAIL_FROM_NAME', 'LvlUp');

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);
        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new \RuntimeException("SMTP connect failed to {$host}:{$port} ($errno $errstr)");
        }
        stream_set_timeout($socket, 15);

        try {
            self::expect(self::readReply($socket), [220]);

            self::writeCmd($socket, 'EHLO localhost');
            self::expect(self::readReply($socket), [250]);

            if ($encryption === 'tls') {
                self::writeCmd($socket, 'STARTTLS');
                self::expect(self::readReply($socket), [220]);
                if (!@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('STARTTLS negotiation failed');
                }
                self::writeCmd($socket, 'EHLO localhost');
                self::expect(self::readReply($socket), [250]);
            }

            if ($user !== '') {
                self::writeCmd($socket, 'AUTH LOGIN');
                self::expect(self::readReply($socket), [334]);
                self::writeCmd($socket, base64_encode($user));
                self::expect(self::readReply($socket), [334]);
                self::writeCmd($socket, base64_encode($pass));
                self::expect(self::readReply($socket), [235]);
            }

            self::writeCmd($socket, 'MAIL FROM:<' . $from . '>');
            self::expect(self::readReply($socket), [250]);

            self::writeCmd($socket, 'RCPT TO:<' . $to . '>');
            self::expect(self::readReply($socket), [250, 251]);

            self::writeCmd($socket, 'DATA');
            self::expect(self::readReply($socket), [354]);

            $message = self::buildMessage($to, $from, $fromName, $subject, $textBody, $htmlBody);
            // Dot-stuff lines beginning with a period
            $message = preg_replace('/^\./m', '..', $message);
            self::writeCmd($socket, $message . "\r\n.");
            self::expect(self::readReply($socket), [250]);

            self::writeCmd($socket, 'QUIT');
            fclose($socket);
        } catch (\Throwable $e) {
            fclose($socket);
            throw $e;
        }
    }

    private static function writeCmd($socket, string $cmd): void
    {
        $line = str_ends_with($cmd, "\r\n") ? rtrim($cmd, "\r\n") : $cmd;
        $data = $line . "\r\n";
        $written = fwrite($socket, $data);
        if ($written === false || $written < strlen($data)) {
            throw new \RuntimeException('Failed writing to SMTP socket');
        }
    }

    private static function readReply($socket): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        if ($response === '') {
            throw new \RuntimeException('Empty SMTP response (connection closed?)');
        }
        return $response;
    }

    private static function expect(string $response, array $codes): void
    {
        $code = (int) substr(trim($response), 0, 3);
        if (!in_array($code, $codes, true)) {
            throw new \RuntimeException('Unexpected SMTP reply: ' . trim($response));
        }
    }

    private static function encodeHeader(string $value): string
    {
        if (preg_match('/[^\x20-\x7E]/', $value)) {
            return '=?UTF-8?B?' . base64_encode($value) . '?=';
        }
        return $value;
    }

    private static function buildMessage(string $to, string $from, string $fromName, string $subject, string $textBody, string $htmlBody): string
    {
        $boundary = '=_lvlup_' . bin2hex(random_bytes(12));
        $headers = [
            'Date: ' . date(DATE_RFC2822),
            'From: ' . self::encodeHeader($fromName) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . self::encodeHeader($subject),
            'Message-ID: <' . bin2hex(random_bytes(16)) . '@lvlup.local>',
            'MIME-Version: 1.0',
            'Auto-Submitted: auto-generated',
        ];

        if ($htmlBody !== '') {
            $headers[] = 'Content-Type: multipart/alternative; boundary="' . $boundary . '"';
            $body = "--{$boundary}\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($textBody), 76, "\r\n") . "\r\n"
                . "--{$boundary}\r\n"
                . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($htmlBody), 76, "\r\n") . "\r\n"
                . "--{$boundary}--\r\n";
        } else {
            $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            $headers[] = 'Content-Transfer-Encoding: base64';
            $body = chunk_split(base64_encode($textBody), 76, "\r\n");
        }

        return implode("\r\n", $headers) . "\r\n\r\n" . rtrim($body, "\r\n");
    }

    private static function writeSpool(string $to, string $subject, string $textBody, string $htmlBody, string $transport): void
    {
        try {
            $dir = __DIR__ . '/../storage/mail';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $dir . '/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.json';
            @file_put_contents($file, json_encode([
                'to' => $to,
                'subject' => $subject,
                'text' => $textBody,
                'html' => $htmlBody,
                'transport' => $transport,
                'created_at' => date('c'),
            ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        } catch (\Throwable $e) {
            error_log('Mailer spool write failed: ' . $e->getMessage());
        }
    }
}
