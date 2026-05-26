<?php
namespace App\Services;

use Exception;

class EmailService
{
    private string $from;
    private string $fromName;
    private string $smtpHost;
    private int    $smtpPort;
    private string $smtpUser;
    private string $smtpPass;
    private bool   $smtpEnabled;

    public function __construct()
    {
        $this->from        = $_ENV['MAIL_FROM']      ?? 'noreply@fooddelivery.com';
        $this->fromName    = $_ENV['MAIL_FROM_NAME'] ?? 'Food Delivery';
        $this->smtpHost    = $_ENV['MAIL_HOST']      ?? 'localhost';
        $this->smtpPort    = (int)($_ENV['MAIL_PORT']?? 587);
        $this->smtpUser    = $_ENV['MAIL_USER']      ?? '';
        $this->smtpPass    = $_ENV['MAIL_PASS']      ?? '';
        $this->smtpEnabled = !empty($this->smtpUser);
    }

    // ── Public API ────────────────────────────────────────────────────────

    public function sendWelcome(array $user): bool
    {
        $subject = "Bem-vindo ao Food Delivery, {$user['name']}!";
        $body    = $this->renderTemplate('welcome', [
            'name'      => $user['name'],
            'email'     => $user['email'],
            'login_url' => $this->appUrl('/login'),
        ]);
        return $this->send($user['email'], $user['name'], $subject, $body);
    }

    public function sendPasswordReset(array $user, string $token): bool
    {
        $subject  = 'Redefinição de senha – Food Delivery';
        $resetUrl = $this->appUrl("/reset-password?token={$token}");
        $body     = $this->renderTemplate('password-reset', [
            'name'      => $user['name'],
            'reset_url' => $resetUrl,
            'expires'   => '2 horas',
        ]);
        return $this->send($user['email'], $user['name'], $subject, $body);
    }

    public function sendOrderConfirmation(array $order, array $user): bool
    {
        $subject = "Pedido #{$order['id']} confirmado!";
        $body    = $this->renderTemplate('order-confirmation', [
            'name'       => $user['name'],
            'order'      => $order,
            'track_url'  => $this->appUrl("/orders/{$order['id']}"),
        ]);
        return $this->send($user['email'], $user['name'], $subject, $body);
    }

    public function sendOrderStatusUpdate(array $order, array $user): bool
    {
        $statusLabels = [
            'confirmed'  => 'Confirmado',
            'preparing'  => 'Em preparo',
            'dispatched' => 'Saiu para entrega',
            'delivered'  => 'Entregue',
            'cancelled'  => 'Cancelado',
        ];
        $label   = $statusLabels[$order['status']] ?? ucfirst($order['status']);
        $subject = "Pedido #{$order['id']}: {$label}";
        $body    = $this->renderTemplate('order-status', [
            'name'    => $user['name'],
            'order'   => $order,
            'status'  => $label,
            'track_url' => $this->appUrl("/orders/{$order['id']}"),
        ]);
        return $this->send($user['email'], $user['name'], $subject, $body);
    }

    // ── Core send ─────────────────────────────────────────────────────────

    public function send(string $to, string $toName, string $subject, string $htmlBody): bool
    {
        if ($this->smtpEnabled) {
            return $this->sendSmtp($to, $toName, $subject, $htmlBody);
        }
        return $this->sendMail($to, $toName, $subject, $htmlBody);
    }

    // ── Transports ────────────────────────────────────────────────────────

    private function sendMail(string $to, string $toName, string $subject, string $html): bool
    {
        $headers  = implode("\r\n", [
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "From: {$this->fromName} <{$this->from}>",
            "Reply-To: {$this->from}",
            "X-Mailer: PHP/" . PHP_VERSION,
        ]);
        return mail("$toName <$to>", $subject, $html, $headers);
    }

    private function sendSmtp(string $to, string $toName, string $subject, string $html): bool
    {
        // Minimal raw-socket SMTP (no external library required)
        try {
            $socket = fsockopen(
                ($this->smtpPort === 465 ? 'ssl://' : '') . $this->smtpHost,
                $this->smtpPort,
                $errno, $errstr, 10
            );
            if (!$socket) throw new Exception("SMTP connect failed: $errstr ($errno)");

            $boundary = bin2hex(random_bytes(8));
            $message  = $this->buildSmtpMessage($to, $toName, $subject, $html, $boundary);

            $this->smtpCommand($socket, null, 220);
            $this->smtpCommand($socket, "EHLO {$this->smtpHost}", 250);
            if ($this->smtpPort === 587) {
                $this->smtpCommand($socket, "STARTTLS", 220);
                stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $this->smtpCommand($socket, "EHLO {$this->smtpHost}", 250);
            }
            $this->smtpCommand($socket, "AUTH LOGIN", 334);
            $this->smtpCommand($socket, base64_encode($this->smtpUser), 334);
            $this->smtpCommand($socket, base64_encode($this->smtpPass), 235);
            $this->smtpCommand($socket, "MAIL FROM:<{$this->from}>", 250);
            $this->smtpCommand($socket, "RCPT TO:<$to>", 250);
            $this->smtpCommand($socket, "DATA", 354);
            fwrite($socket, $message . "\r\n.\r\n");
            $this->smtpCommand($socket, null, 250);
            $this->smtpCommand($socket, "QUIT", 221);
            fclose($socket);
            return true;
        } catch (Exception $e) {
            error_log("EmailService SMTP error: " . $e->getMessage());
            return false;
        }
    }

    private function smtpCommand($socket, ?string $cmd, int $expected): string
    {
        if ($cmd !== null) fwrite($socket, "$cmd\r\n");
        $response = fgets($socket, 512);
        $code     = (int)substr($response, 0, 3);
        if ($code !== $expected) {
            throw new Exception("SMTP unexpected response: $response (expected $expected)");
        }
        return $response;
    }

    private function buildSmtpMessage(
        string $to, string $toName, string $subject, string $html, string $boundary
    ): string {
        $lines = [
            "From: {$this->fromName} <{$this->from}>",
            "To: $toName <$to>",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "MIME-Version: 1.0",
            "Content-Type: multipart/alternative; boundary=\"$boundary\"",
            "",
            "--$boundary",
            "Content-Type: text/plain; charset=UTF-8",
            "",
            strip_tags($html),
            "",
            "--$boundary",
            "Content-Type: text/html; charset=UTF-8",
            "",
            $html,
            "",
            "--$boundary--",
        ];
        return implode("\r\n", $lines);
    }

    // ── Templates ─────────────────────────────────────────────────────────

    private function renderTemplate(string $name, array $vars): string
    {
        $tplFile = __DIR__ . "/../templates/emails/{$name}.php";

        if (file_exists($tplFile)) {
            extract($vars);
            ob_start();
            include $tplFile;
            return ob_get_clean();
        }

        // Fallback inline template
        return $this->defaultTemplate($name, $vars);
    }

    private function defaultTemplate(string $name, array $vars): string
    {
        $name  = $vars['name'] ?? 'Cliente';
        $extra = '';

        if (isset($vars['reset_url'])) {
            $extra = "<p><a href='{$vars['reset_url']}' style='background:#e84040;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;'>Redefinir Senha</a></p>"
                   . "<p style='color:#888;font-size:13px;'>Expira em: {$vars['expires']}</p>";
        } elseif (isset($vars['track_url'])) {
            $extra = "<p><a href='{$vars['track_url']}' style='background:#e84040;color:#fff;padding:12px 24px;border-radius:6px;text-decoration:none;display:inline-block;'>Acompanhar Pedido</a></p>";
        }

        return <<<HTML
        <!DOCTYPE html>
        <html><head><meta charset="UTF-8"></head>
        <body style="font-family:sans-serif;background:#f9f9f9;padding:40px;">
          <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.08)">
            <div style="background:#e84040;padding:28px 32px;">
              <h1 style="color:#fff;margin:0;font-size:22px;">🍔 Food Delivery</h1>
            </div>
            <div style="padding:32px;">
              <p style="font-size:17px;">Olá, <strong>{$name}</strong>!</p>
              {$extra}
              <hr style="border:none;border-top:1px solid #eee;margin:24px 0;">
              <p style="color:#999;font-size:12px;">Food Delivery &copy; 2024 · Todos os direitos reservados</p>
            </div>
          </div>
        </body></html>
        HTML;
    }

    private function appUrl(string $path = ''): string
    {
        $base = rtrim($_ENV['APP_URL'] ?? 'http://localhost', '/');
        return $base . $path;
    }
}