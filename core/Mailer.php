<?php
/**
 * Email Manager
 * Washington Healthcare EMDM
 * PHPMailer wrapper with templates for all system emails.
 */

require_once __DIR__ . '/../config/env.php';

class Mailer {
    /** @var array Mail configuration */
    private static array $config = [];

    /** @var bool Whether mailer is configured */
    private static bool $configured = false;

    /**
     * Initialize mail configuration.
     *
     * @return void
     */
    private static function init(): void {
        if (self::$configured) {
            return;
        }
        self::$config = Env::getMailConfig();
        self::$configured = true;
    }

    /**
     * Send an email using PHP mail() as fallback.
     * In production, integrate PHPMailer or SMTP library here.
     *
     * @param string $to Recipient email
     * @param string $subject Email subject
     * @param string $body HTML body
     * @param string|null $altBody Plain text alternative
     * @return bool
     */
    public static function send(string $to, string $subject, string $body, ?string $altBody = null): bool {
        self::init();

        $from = self::$config['from_address'] ?? 'noreply@washingtonhealthcare.et';
        $fromName = self::$config['from_name'] ?? 'Washington Healthcare EMDM';

        $headers = "From: {$fromName} <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $wrappedBody = self::wrapTemplate($subject, $body);

        $sent = mail($to, $subject, $wrappedBody, $headers);

        if (!$sent) {
            error_log("[MAIL ERROR] Failed to send email to {$to}: {$subject}");
        }

        return $sent;
    }

    /**
     * Send welcome email with temporary password.
     *
     * @param string $to
     * @param string $name
     * @param string $username
     * @param string $tempPassword
     * @return bool
     */
    public static function sendWelcome(string $to, string $name, string $username, string $tempPassword): bool {
        $subject = 'Welcome to Washington Healthcare EMDM';
        $body = "
            <h2>Welcome, {$name}!</h2>
            <p>Your account has been created on the Washington Healthcare EMDM system.</p>
            <table style='border-collapse:collapse;'>
                <tr><td style='padding:8px;border:1px solid #e2e8f0;'><strong>Username:</strong></td><td style='padding:8px;border:1px solid #e2e8f0;'>{$username}</td></tr>
                <tr><td style='padding:8px;border:1px solid #e2e8f0;'><strong>Temporary Password:</strong></td><td style='padding:8px;border:1px solid #e2e8f0;'><code>{$tempPassword}</code></td></tr>
            </table>
            <p><strong>You must change your password on first login.</strong></p>
            <p><a href='" . BASE_URL . '/modules/auth/login.php' . "' style='display:inline-block;padding:12px 24px;background:#1b3a6b;color:#fff;text-decoration:none;border-radius:8px;'>Login to EMDM</a></p>
            <p style='color:#6b7280;font-size:12px;'>If you did not request this account, please contact IT Security immediately.</p>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Send password reset email.
     *
     * @param string $to
     * @param string $name
     * @param string $resetUrl
     * @return bool
     */
    public static function sendPasswordReset(string $to, string $name, string $resetUrl): bool {
        $subject = 'Password Reset Request';
        $body = "
            <h2>Hello, {$name}</h2>
            <p>We received a request to reset your password for the Washington Healthcare EMDM system.</p>
            <p>Click the link below to reset your password. This link expires in 1 hour.</p>
            <p><a href='{$resetUrl}' style='display:inline-block;padding:12px 24px;background:#e63946;color:#fff;text-decoration:none;border-radius:8px;'>Reset Password</a></p>
            <p>Or copy and paste this URL: {$resetUrl}</p>
            <p style='color:#6b7280;font-size:12px;'>If you did not request this, please ignore this email or contact IT Security.</p>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Send password changed notification.
     *
     * @param string $to
     * @param string $name
     * @return bool
     */
    public static function sendPasswordChanged(string $to, string $name): bool {
        $subject = 'Your Password Has Been Changed';
        $body = "
            <h2>Hello, {$name}</h2>
            <p>Your password for the Washington Healthcare EMDM system was recently changed.</p>
            <p>If you made this change, no further action is needed.</p>
            <p style='color:#e63946;'><strong>If you did not make this change, contact IT Security immediately.</strong></p>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Send role assignment notification.
     *
     * @param string $to
     * @param string $name
     * @param string $roleName
     * @param string $action granted or revoked
     * @return bool
     */
    public static function sendRoleNotification(string $to, string $name, string $roleName, string $action): bool {
        $subject = "Role {$action}: {$roleName}";
        $body = "
            <h2>Hello, {$name}</h2>
            <p>Your role <strong>{$roleName}</strong> has been <strong>{$action}</strong> in the Washington Healthcare EMDM system.</p>
            <p>If you have questions, contact your HR Administrator.</p>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Send account deactivation notification.
     *
     * @param string $to
     * @param string $name
     * @param string $reason
     * @return bool
     */
    public static function sendDeactivation(string $to, string $name, string $reason): bool {
        $subject = 'Account Deactivated';
        $body = "
            <h2>Hello, {$name}</h2>
            <p>Your account on the Washington Healthcare EMDM system has been deactivated.</p>
            <p><strong>Reason:</strong> {$reason}</p>
            <p>If you believe this is an error, please contact HR immediately.</p>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Send Master Admin login alert.
     *
     * @param string $to
     * @param string $ip
     * @param string $time
     * @return bool
     */
    public static function sendMasterAdminLoginAlert(string $to, string $ip, string $time): bool {
        $subject = 'Security Alert: Master Admin Login';
        $body = "
            <h2 style='color:#e63946;'>Security Alert</h2>
            <p>A Master Admin login was detected on your account.</p>
            <table style='border-collapse:collapse;'>
                <tr><td style='padding:8px;border:1px solid #e2e8f0;'><strong>IP Address:</strong></td><td style='padding:8px;border:1px solid #e2e8f0;'>{$ip}</td></tr>
                <tr><td style='padding:8px;border:1px solid #e2e8f0;'><strong>Time:</strong></td><td style='padding:8px;border:1px solid #e2e8f0;'>{$time}</td></tr>
            </table>
            <p style='color:#e63946;'><strong>If this was not you, take immediate action.</strong></p>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Send leave status notification.
     *
     * @param string $to
     * @param string $name
     * @param string $status approved/rejected
     * @param string $leaveType
     * @param string $dates
     * @return bool
     */
    public static function sendLeaveStatus(string $to, string $name, string $status, string $leaveType, string $dates): bool {
        $color = $status === 'approved' ? '#2dc653' : '#e63946';
        $subject = "Leave Request {$status}";
        $body = "
            <h2>Hello, {$name}</h2>
            <p>Your leave request has been <strong style='color:{$color};'>{$status}</strong>.</p>
            <table style='border-collapse:collapse;'>
                <tr><td style='padding:8px;border:1px solid #e2e8f0;'><strong>Leave Type:</strong></td><td style='padding:8px;border:1px solid #e2e8f0;'>{$leaveType}</td></tr>
                <tr><td style='padding:8px;border:1px solid #e2e8f0;'><strong>Dates:</strong></td><td style='padding:8px;border:1px solid #e2e8f0;'>{$dates}</td></tr>
            </table>
        ";
        return self::send($to, $subject, $body);
    }

    /**
     * Wrap email body in standard template.
     *
     * @param string $title
     * @param string $body
     * @return string
     */
    private static function wrapTemplate(string $title, string $body): string {
        return "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>{$title}</title>
    <style>
        body { font-family: 'Inter', Arial, sans-serif; background: #f4f7fb; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.08); }
        .header { background: #1b3a6b; padding: 24px; text-align: center; }
        .header h1 { color: #ffffff; margin: 0; font-size: 20px; font-family: 'Poppins', sans-serif; }
        .content { padding: 32px; color: #1a1a2e; line-height: 1.6; }
        .footer { background: #f4f7fb; padding: 16px; text-align: center; font-size: 12px; color: #6b7280; }
        code { background: #f4f7fb; padding: 2px 6px; border-radius: 4px; font-family: monospace; }
    </style>
</head>
<body>
    <div class='container'>
        <div class='header'><h1>Washington Healthcare</h1></div>
        <div class='content'>{$body}</div>
        <div class='footer'>
            <p>Washington Healthcare EMDM System</p>
            <p>This is an automated message. Please do not reply.</p>
        </div>
    </div>
</body>
</html>";
    }
}
