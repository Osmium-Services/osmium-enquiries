<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Models;

use Osmium\Core\Library\MailerInterface;
use Osmium\Core\Library\PlainTextMailer;

/**
 * Emails an enquiry, and keeps it only when that fails.
 */
class EnquiryDelivery
{
    /**
     * Who gets the email. Test submissions from local and staging must never reach the business's inboxes, so
     * anywhere but live goes to the admin email.
     *
     * @param \Osmium\Core\Config|\stdClass $config
     * @return array<int, array{email: string, name: string}>
     */
    public static function recipients(object $config, string $companyEmail): array
    {
        $isLive = ($config->site->environment ?? '') === 'live';
        $listed = \array_map('strval', (array) ($config->company->enquiryRecipients ?? []));
        $liveEmails = $listed ?: [$companyEmail];
        $emails = $isLive ? $liveEmails : [(string) $config->site->adminEmail];

        return \array_map(static fn (string $address): array => ['email' => $address, 'name' => 'Enquiries'], $emails);
    }

    /**
     * @param array<int, array{email: string, name: string}> $recipients
     * @param array{title: string, name: string, email: string, subject: string, message: string} $enquiry
     * @return bool Whether the mail provider accepted the email
     */
    public static function send(MailerInterface $mailer, array $recipients, array $enquiry, string $siteName): bool
    {
        $subject = EnquiryMessage::emailSubject($enquiry);
        $text = EnquiryMessage::emailText(enquiry: $enquiry, siteName: $siteName);
        $html = '<p>' . \nl2br(\htmlspecialchars($text, ENT_QUOTES, 'UTF-8')) . '</p>';

        try {
            $result = $mailer instanceof PlainTextMailer
                ? $mailer->send(recipients: $recipients, subject: $subject, htmlBody: $html, textBody: $text)
                : $mailer->send(recipients: $recipients, subject: $subject, htmlBody: $html);
        } catch (\Throwable $e) {
            \error_log('Enquiry email threw: ' . $e::class);

            return false;
        }

        return $result['success'] === true;
    }
}
