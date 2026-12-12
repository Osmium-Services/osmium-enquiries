<?php

declare(strict_types=1);

/**
 * Enquiries whose email failed, rendered by Osmium\Modules\Admin\Core\ListView.
 */
return [
    'active' => [
        'id' => 'enquiries',
        'title' => 'Unsent Enquiries',
        'icon' => 'bx-envelope',
        'noun' => ['enquiry', 'enquiries'],
        'endpoint' => 'enquiries/action/',
        'order' => null,
        'note' => 'Only messages whose email could not be sent are kept here. Reply to them directly. Each is removed for good after 30 days.',
        'emptyText' => 'No unsent enquiries',
        'columns' => [
            [
                'key' => 'created_at',
                'label' => 'Received',
                'type' => 'text',
                'small' => true,
                'nowrap' => true,
                'sortKey' => 'created_at',
                'format' => static function (string $value): string {
                    $receivedAt = \strtotime($value);

                    return $receivedAt === false ? '' : \date('j M Y, g:ia', $receivedAt);
                },
            ],
            ['key' => 'name', 'label' => 'Name', 'type' => 'text', 'strong' => true],
            [
                'key' => 'email',
                'label' => 'Email',
                'type' => 'html',
                'render' => function (array $row, array $context): string {
                    $email = \htmlspecialchars((string) ($row['email'] ?? ''));

                    return '<a href="mailto:' . $email . '">' . $email . '</a>';
                },
            ],
            [
                'key' => 'message',
                'label' => 'Message',
                'type' => 'html',
                'fill' => true,
                'render' => function (array $row, array $context): string {
                    $heading = \trim((string) $row['title'] . ($row['subject'] !== '' ? ': ' . $row['subject'] : ''));

                    return '<div class="small text-muted">' . \htmlspecialchars($heading) . '</div>' . \nl2br(\htmlspecialchars((string) $row['message']));
                },
            ],
        ],
        'actions' => [
            [
                'label' => 'Delete',
                'icon' => 'bx-trash',
                'action' => 'delete',
                'confirm' => 'Permanently delete this enquiry? This cannot be undone!',
                'danger' => true,
            ],
        ],
    ],
];
