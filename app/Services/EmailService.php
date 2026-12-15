<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

class EmailService
{
    /**
     * Send an HTML email rendered from a Blade view.
     *
     * New optional params (appended, so existing callers keep working):
     *  - $trackingToken  : adds open pixel + click redirects
     *  - $unsubscribeUrl : adds List-Unsubscribe headers
     *
     * @throws PHPMailerException
     */
    public function send(
        string $to,
        string $toName,
        string $subject,
        string $view,
        array $data = [],
        array $attachments = [],
        ?string $replyTo = null,
        array $cc = [],
        array $bcc = [],
        ?string $trackingToken = null,
        ?string $unsubscribeUrl = null,
    ): bool {
        $mailer = $this->buildMailer();

        try {
            $mailer->addAddress($to, $toName);

            if ($replyTo) {
                $mailer->addReplyTo($replyTo);
            }

            foreach ($cc as $ccAddress) {
                $mailer->addCC($ccAddress);
            }

            foreach ($bcc as $bccAddress) {
                $mailer->addBCC($bccAddress);
            }

            foreach ($attachments as $attachment) {
                $mailer->addAttachment($attachment['path'], $attachment['name'] ?? '');
            }

            if ($unsubscribeUrl) {
                $mailer->addCustomHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>');
                $mailer->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            }

            $html = view($view, $data)->render();

            if ($trackingToken) {
                $html = $this->addTracking($html, $trackingToken);
            }

            $mailer->isHTML(true);
            $mailer->Subject = $subject;
            $mailer->Body    = $html;
            $mailer->AltBody = $this->toPlainText($html);

            $mailer->send();

            return true;
        } catch (PHPMailerException $e) {
            Log::error('EmailService: send failed', [
                'to'    => $to,
                'view'  => $view,
                'error' => $mailer->ErrorInfo ?: $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Click tracking: rewrite http(s) links on allowed hosts through /e/c/{token}.
     * Open tracking: 1x1 pixel before </body>.
     */
    protected function addTracking(string $html, string $token): string
    {
        $allowed = LifecycleService::allowedHosts();

        $html = preg_replace_callback('/href="(https?:\/\/[^"]+)"/i', function ($m) use ($token, $allowed) {
            $target = html_entity_decode($m[1]);
            $host   = strtolower((string) parse_url($target, PHP_URL_HOST));

            if (str_contains($target, '/e/unsubscribe/') || ! in_array($host, $allowed, true)) {
                return $m[0];
            }

            return 'href="' . e(url('/e/c/' . $token) . '?u=' . urlencode($target)) . '"';
        }, $html);

        $pixel = '<img src="' . e(url('/e/o/' . $token . '.gif')) . '" width="1" height="1" alt="" style="display:none;border:0;">';

        return str_ireplace('</body>', $pixel . '</body>', $html);
    }

    protected function toPlainText(string $html): string
    {
        $text = preg_replace('#<(head|style|script)[^>]*>.*?</\1>#is', '', $html);
        $text = preg_replace('#<br\s*/?>|</p>|</tr>|</h1>#i', "\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace("/[ \t]+/", ' ', $text);

        return trim(preg_replace("/\n\s*\n+/", "\n\n", $text));
    }

    /**
     * Build a fully configured PHPMailer instance.
     * This is the ONLY place SMTP configuration lives.
     */
    protected function buildMailer(): PHPMailer
    {
        $smtp = DB::table('smtp_settings')->first();

        if (! $smtp) {
            throw new RuntimeException('EmailService: smtp_settings row not found.');
        }

        $mailer = new PHPMailer(true);

        $mailer->isSMTP();
        $mailer->Host       = $smtp->smtp_host;
        $mailer->SMTPAuth   = true;
        $mailer->Username   = $smtp->smtp_username;
        $mailer->Password   = $smtp->smtp_password;
        $mailer->SMTPSecure = $smtp->smtp_encryption == 'ssl'
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
        $mailer->Port       = $smtp->smtp_port;
        $mailer->Timeout    = 30;

        $mailer->setFrom(
            config('mail.error_report_email') ?: config('mail.from.address'),
            'InvoiceZy'
        );

        $mailer->CharSet = 'UTF-8';

        return $mailer;
    }
}
