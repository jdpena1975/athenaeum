<?php
/**
 * Mailer.php
 *
 * Minimal email sender supporting php_mail and SMTP (with STARTTLS/SSL).
 * No external dependencies — uses PHP sockets for SMTP.
 */
final class Mailer {

    private string $lastError = '';

    public function __construct(private readonly array $settings) {}

    public function getLastError(): string {
        return $this->lastError;
    }

    /**
     * Send an HTML email.
     * Returns true on apparent success, false on failure.
     */
    public function send(string $to, string $subject, string $bodyHtml): bool {
        $from = trim($this->settings['email_from'] ?? '');
        if (!$from || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $method = $this->settings['email_method'] ?? 'php_mail';
        return $method === 'smtp'
            ? $this->sendSmtp($to, $subject, $bodyHtml, $from)
            : $this->sendPhpMail($to, $subject, $bodyHtml, $from);
    }

    // ──────────────────────────────────────────────────────────────────
    // PHP mail()
    // ──────────────────────────────────────────────────────────────────
    private function sendPhpMail(string $to, string $subject, string $bodyHtml, string $from): bool {
        $fromName = $this->settings['email_from_name'] ?? ($this->settings['site_title'] ?? 'Athenaeum');
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=utf-8\r\n";
        $headers .= "From: {$fromName} <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        return (bool) @mail($to, $subject, $this->wrapHtml($bodyHtml), $headers);
    }

    // ──────────────────────────────────────────────────────────────────
    // SMTP via PHP sockets
    // ──────────────────────────────────────────────────────────────────
    private function sendSmtp(string $to, string $subject, string $bodyHtml, string $from): bool {
        $host = trim($this->settings['smtp_host'] ?? '');
        $port = (int)($this->settings['smtp_port'] ?? 587);
        $user = $this->settings['smtp_user'] ?? '';
        $pass = $this->settings['smtp_password'] ?? '';
        $enc  = $this->settings['smtp_encryption'] ?? 'tls';
        $fromName = $this->settings['email_from_name'] ?? ($this->settings['site_title'] ?? 'Athenaeum');

        if (!$host) {
            return false;
        }

        $socketHost = ($enc === 'ssl') ? "ssl://{$host}" : $host;

        $conn = @fsockopen($socketHost, $port, $errno, $errstr, 10);
        if (!$conn) {
            $this->lastError = "SMTP connection failed ({$errno}): {$errstr}";
            return false;
        }

        $read = static function() use ($conn): string {
            $data = '';
            while (!feof($conn)) {
                $line = fgets($conn, 515);
                if ($line === false) break;
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') break;
            }
            return $data;
        };

        $write = static function(string $cmd) use ($conn): void {
            fputs($conn, $cmd . "\r\n");
        };

        $ehlo = 'localhost';
        if (!empty($_SERVER['SERVER_NAME'])) {
            $ehlo = $_SERVER['SERVER_NAME'];
        }

        $read(); // server banner
        $write("EHLO {$ehlo}");
        $read();

        // Upgrade to TLS if required
        if ($enc === 'tls') {
            $write('STARTTLS');
            $read();
            if (!@stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($conn);
                return false;
            }
            $write("EHLO {$ehlo}");
            $read();
        }

        // Authentication
        if ($user !== '') {
            $write('AUTH LOGIN');
            $read();
            $write(base64_encode($user));
            $read();
            $write(base64_encode($pass));
            $authResp = $read();
            if (!str_starts_with(trim($authResp), '2')) {
                fclose($conn);
                return false;
            }
        }

        $write("MAIL FROM:<{$from}>");
        $read();

        $write("RCPT TO:<{$to}>");
        $rcptResp = $read();
        if (!str_starts_with(trim($rcptResp), '2')) {
            fclose($conn);
            return false;
        }

        $write('DATA');
        $read();

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $body = $this->wrapHtml($bodyHtml);

        $msg  = "From: {$fromName} <{$from}>\r\n";
        $msg .= "To: {$to}\r\n";
        $msg .= "Subject: {$encodedSubject}\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: text/html; charset=utf-8\r\n";
        $msg .= "\r\n";
        $msg .= $body;
        $msg .= "\r\n.";

        $write($msg);
        $dataResp = $read();

        $write('QUIT');
        $read();
        fclose($conn);

        return str_starts_with(trim($dataResp), '2');
    }

    // ──────────────────────────────────────────────────────────────────
    // HTML wrapper
    // ──────────────────────────────────────────────────────────────────
    private function wrapHtml(string $inner): string {
        $site = htmlspecialchars($this->settings['site_title'] ?? 'Athenaeum', ENT_QUOTES, 'UTF-8');
        $contactParts = array_filter([
            trim((string)($this->settings['institution_address'] ?? '')),
            trim((string)($this->settings['institution_phone'] ?? '')),
            trim((string)($this->settings['institution_email'] ?? '')),
        ]);
        $contactHtml = '';
        if (!empty($contactParts)) {
            $contactHtml = '<p style="color:#666;font-size:11px;margin-top:20px;border-top:1px solid #eee;padding-top:10px">'
                . htmlspecialchars(implode(' · ', $contactParts), ENT_QUOTES, 'UTF-8') . '</p>';
        }
        return <<<HTML
        <!DOCTYPE html>
        <html><body style="font-family:sans-serif;max-width:600px;margin:0 auto;padding:24px">
        <p style="color:#666;font-size:12px;border-bottom:1px solid #eee;padding-bottom:8px;margin-bottom:16px">{$site}</p>
        {$inner}
        {$contactHtml}
        <p style="color:#aaa;font-size:11px;margin-top:16px">This is an automated message. Please do not reply.</p>
        </body></html>
        HTML;
    }
}
