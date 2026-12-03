<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Models;

/**
 * The site's enquiry settings, kept in app/config/services/osmium-enquiries.json.php. Free of the database.
 */
class EnquirySettings
{
    public const CONFIG_FILE_PATH = 'app/config/services/osmium-enquiries.json.php';
    public const DEFAULTS = [
        'formPage' => '/contact/',
        'thankYouPage' => '/contact-thank-you/',
        'blockedEmailText' => '',
        'formTitles' => '',
    ];

    /** @return array{formPage: string, thankYouPage: string, blockedEmailText: string, formTitles: string} */
    public static function get(string $path = self::CONFIG_FILE_PATH): array
    {
        $content = \is_file($path) ? (string) \file_get_contents($path) : '';
        $jsonStart = \strpos($content, '{');
        $noSettings = $jsonStart === false;
        if ($noSettings) return self::DEFAULTS;

        $decoded = \json_decode(\substr($content, $jsonStart), associative: true);
        $saved = \is_array($decoded['enquiries'] ?? null) ? $decoded['enquiries'] : [];

        return \array_merge(self::DEFAULTS, \array_map('strval', \array_intersect_key($saved, self::DEFAULTS)));
    }

    /** @param array<string, string> $settings */
    public static function save(array $settings, string $path = self::CONFIG_FILE_PATH): void
    {
        $dir = \dirname($path);
        $dirExists = \is_dir($dir);
        if (!$dirExists) \mkdir(directory: $dir, permissions: 0755, recursive: true);

        $json = \json_encode(
            value: ['enquiries' => \array_intersect_key($settings, self::DEFAULTS)],
            flags: JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );

        \file_put_contents($path, "<?php exit(); ?>\n" . $json . "\n");
    }

    /** A page on this site: one leading slash, no spaces or backslashes, so a visitor is never sent elsewhere */
    public static function isSitePath(string $path): bool
    {
        return \preg_match('#^/(?![/\\\\])[^\s\\\\]*$#', $path) === 1;
    }
}
