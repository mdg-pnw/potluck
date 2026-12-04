<?php
declare(strict_types=1);

require_once ROOT_DIR . '/lib/PHPMailer/Exception.php';
require_once ROOT_DIR . '/lib/PHPMailer/PHPMailer.php';
require_once ROOT_DIR . '/lib/PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;

/** Plain-text mail over SMTP (or PHP mail() if no SMTP host is set). */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $from = (string) (cfg('mail.from_email') ?: cfg('mail.smtp_user'));
        if ($from === '') {
            app_log('mail.log', "NOT SENT to $to: set mail.from_email in app/config.php");
            return false;
        }

        $m = new PHPMailer(true);
        try {
            $m->CharSet = 'UTF-8';
            if ($host = (string) cfg('mail.smtp_host', '')) {
                $m->isSMTP();
                $m->Host = $host;
                $m->Port = (int) cfg('mail.smtp_port', 465);
                $m->Timeout = 15;
                $user = (string) cfg('mail.smtp_user', '');
                if ($user !== '') {
                    $m->SMTPAuth = true;
                    $m->Username = $user;
                    $m->Password = (string) cfg('mail.smtp_pass', '');
                }
                $m->SMTPSecure = match (cfg('mail.smtp_secure', 'ssl')) {
                    'ssl'   => PHPMailer::ENCRYPTION_SMTPS,
                    'tls'   => PHPMailer::ENCRYPTION_STARTTLS,
                    default => '',
                };
            } else {
                $m->isMail();
            }
            $m->setFrom($from, (string) cfg('mail.from_name', 'Potluck'));
            $m->addAddress($to);
            $m->Subject = $subject;
            $m->Body = $body;
            $m->isHTML(false);
            $m->send();
            app_log('mail.log', "sent to $to: $subject");
            return true;
        } catch (\Throwable $e) {
            app_log('mail.log', "FAILED to $to: " . $m->ErrorInfo . ' ' . $e->getMessage());
            return false;
        }
    }
}
