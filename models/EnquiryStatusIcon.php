<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Models;

/**
 * admin.status_icons: a pulsing amber envelope in the admin navbar while any enquiry is waiting because its email failed.
 * One count query, and nothing when the list is empty.
 */
class EnquiryStatusIcon
{
    /**
     * @param array<string, mixed> $payload
     * @return array<int, array<string, mixed>>
     */
    public static function icons(array $payload): array
    {
        $waiting = (new Enquiry($payload['osmium']->dataSource))->countRecent();
        if ($waiting === 0) return [];

        return [self::icon($waiting)];
    }

    /** @return array<string, mixed> */
    public static function icon(int $waiting): array
    {
        return [
            'id' => 'enquiries',
            'title' => $waiting === 1 ? '1 undelivered enquiry' : "{$waiting} undelivered enquiries",
            'icon' => 'bx bx-envelope bx-flashing',
            'path' => 'enquiries/',
            'color' => 'warning',
        ];
    }
}
