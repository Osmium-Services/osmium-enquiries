<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Models;

/**
 * One enquiry as a contact form sends it: cleaned, checked and turned into an email. Free of the database.
 */
class EnquiryMessage
{
    public const DEFAULT_TITLE = 'New Contact Form Message';

    /**
     * @param array<string, mixed> $input The posted fields
     * @return array{title: string, name: string, email: string, subject: string, message: string}
     */
    public static function clean(array $input, string $formTitles): array
    {
        $field = static fn (string $name): string => \html_entity_decode(\trim(\strip_tags((string) ($input[$name] ?? ''))));

        return [
            'title' => self::title(formKey: $field('form'), formTitles: $formTitles),
            'name' => $field('name'),
            'email' => \strtolower($field('email')),
            'subject' => $field('subject'),
            'message' => $field('message'),
        ];
    }

    /** @param array{name: string, email: string, message: string} $enquiry */
    public static function isValid(array $enquiry): bool
    {
        $incomplete = $enquiry['name'] === '' || $enquiry['message'] === '';
        if ($incomplete) return false;

        return \filter_var($enquiry['email'], FILTER_VALIDATE_EMAIL) !== false;
    }

    /** @param array{email: string, message: string} $enquiry */
    public static function isSpam(array $enquiry, string $blockedEmailText): bool
    {
        $email = $enquiry['email'];
        $blockedCountry = \str_ends_with($email, '.ru') || \str_ends_with($email, '.cn');
        $blockedText = self::containsBlocked(email: $email, blockedEmailText: $blockedEmailText);
        $badSender = $blockedCountry || $blockedText;
        if ($badSender) return true;

        return \preg_match('/[\p{Cyrillic}\p{Han}\p{Hiragana}\p{Katakana}]/u', $enquiry['message']) === 1;
    }

    /** The title for the form's hidden key, from lines of "key = Title". An unknown key gets the default title */
    public static function title(string $formKey, string $formTitles): string
    {
        foreach (\preg_split('/\R/', $formTitles) ?: [] as $line) {
            [$key, $title] = \array_pad(\array_map('trim', \explode('=', $line, 2)), 2, '');
            $matches = $formKey !== '' && $key === $formKey && $title !== '';
            if ($matches) return $title;
        }

        return self::DEFAULT_TITLE;
    }

    /** @param array{title: string, name: string, subject: string} $enquiry */
    public static function emailSubject(array $enquiry): string
    {
        $hasSubject = $enquiry['subject'] !== '';
        $detail = $hasSubject ? $enquiry['subject'] : $enquiry['name'];
        $joiner = $hasSubject ? ': ' : ' from ';
        $oneLine = (string) \preg_replace('/\s+/', ' ', $detail);

        return $enquiry['title'] . $joiner . \mb_substr($oneLine, 0, 100);
    }

    /** @param array{name: string, email: string, subject: string, message: string} $enquiry */
    public static function emailText(array $enquiry, string $siteName): string
    {
        $message = $enquiry['message'];
        $hasLinks = \str_contains($message, 'http') || \str_contains($message, '.com');
        $warning = $hasLinks ? "Possible SPAM: Message contains links/website references\n\n" : '';
        $subjectLine = $enquiry['subject'] !== '' ? "\nSubject: {$enquiry['subject']}" : '';

        return "{$warning}You have received a new message from the {$siteName} website.\n\n"
            . "Name: {$enquiry['name']}\nEmail: {$enquiry['email']}{$subjectLine}\n\nMessage:\n{$message}";
    }

    private static function containsBlocked(string $email, string $blockedEmailText): bool
    {
        $lowered = \strtolower($blockedEmailText);
        $blockedList = \preg_split(pattern: '/[\s,]+/', subject: $lowered, limit: -1, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($blockedList as $blocked) {
            $isBlocked = \str_contains($email, $blocked);
            if ($isBlocked) return true;
        }

        return false;
    }
}
