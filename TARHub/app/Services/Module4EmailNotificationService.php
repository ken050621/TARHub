<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

if (!defined('TARHUB_ROOT')) { http_response_code(403); exit('Direct access forbidden.'); }

final class Module4EmailNotificationService
{
    public function __construct(private PDO $pdo, private array $config = []) {}

    public function deliver(int $notificationId, string $recipient, string $subject, string $body): void
    {
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) return;
        $this->pdo->prepare('INSERT INTO module4_email_outbox (notification_id,recipient_email,subject,body,status,attempts) VALUES (:notification,:recipient,:subject,:body,\'queued\',0)')->execute([
            'notification' => $notificationId, 'recipient' => $recipient, 'subject' => $subject, 'body' => $body,
        ]);
        $outboxId = (int) $this->pdo->lastInsertId();
        try {
            if (strtolower((string) ($this->config['module4_mail_mode'] ?? 'local_log')) === 'local_log') {
                $log = sprintf("[%s] TO: %s | SUBJECT: %s\n%s\n---\n", date('Y-m-d H:i:s'), $recipient, $subject, $body);
                file_put_contents(TARHUB_ROOT . '/storage/module4-mail.log', $log, FILE_APPEND | LOCK_EX);
            } elseif ($mode === 'smtp') {
                $this->sendSmtp($recipient, $subject, $body);
            } else {
                throw new RuntimeException('Unsupported Module 4 mail mode.');
            }
            $this->pdo->prepare("UPDATE module4_email_outbox SET status='sent', attempts=attempts+1, sent_at=NOW(), last_error=NULL WHERE id=:id")->execute(['id' => $outboxId]);
            $this->pdo->prepare('UPDATE module4_notifications SET sent_at=NOW() WHERE id=:id')->execute(['id' => $notificationId]);
        } catch (\Throwable $e) {
            $this->pdo->prepare("UPDATE module4_email_outbox SET status='failed', attempts=attempts+1, last_error=:error WHERE id=:id")->execute(['error' => substr($e->getMessage(), 0, 255), 'id' => $outboxId]);
        }
    }

    private function sendSmtp(string $recipient, string $subject, string $body): void
    {
        $host = (string) ($this->config['module4_smtp_host'] ?? 'smtp.gmail.com');
        $port = (int) ($this->config['module4_smtp_port'] ?? 587);
        $username = trim((string) ($this->config['module4_smtp_username'] ?? ''));
        $password = (string) ($this->config['module4_smtp_password'] ?? '');
        $from = (string) ($this->config['module4_mail_from'] ?? $username);
        if ($username === '' || $password === '') throw new RuntimeException('SMTP username and App Password are not configured.');
        $socket = @stream_socket_client('tcp://' . $host . ':' . $port, $errno, $error, 10);
        if (!is_resource($socket)) throw new RuntimeException('SMTP connection failed: ' . $error);
        stream_set_timeout($socket, 10);
        try {
            $this->smtpExpect($socket, [220]);
            $this->smtpCommand($socket, 'EHLO localhost', [250]);
            $this->smtpCommand($socket, 'STARTTLS', [220]);
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('SMTP TLS negotiation failed.');
            $this->smtpCommand($socket, 'EHLO localhost', [250]);
            $this->smtpCommand($socket, 'AUTH LOGIN', [334]);
            $this->smtpCommand($socket, base64_encode($username), [334]);
            $this->smtpCommand($socket, base64_encode($password), [235]);
            $this->smtpCommand($socket, 'MAIL FROM:<' . $from . '>', [250]);
            $this->smtpCommand($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            fwrite($socket, "DATA\r\n"); $this->smtpExpect($socket, [354]);
            $message = 'From: ' . $from . "\r\nTo: " . $recipient . "\r\nSubject: " . $subject . "\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . str_replace(["\r\n", "\r", "\n"], "\r\n", $body) . "\r\n.\r\n";
            fwrite($socket, $message); $this->smtpExpect($socket, [250]);
            fwrite($socket, "QUIT\r\n");
        } finally { fclose($socket); }
    }

    private function smtpCommand($socket, string $command, array $codes): void
    {
        fwrite($socket, $command . "\r\n"); $this->smtpExpect($socket, $codes);
    }

    private function smtpExpect($socket, array $codes): void
    {
        $response = '';
        do { $line = fgets($socket); if ($line === false) throw new RuntimeException('SMTP server closed the connection.'); $response .= $line; } while (isset($line[3]) && $line[3] === '-');
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $codes, true)) throw new RuntimeException('SMTP error ' . $code . ': ' . trim($response));
    }
}
