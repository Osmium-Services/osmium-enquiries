<?php

declare(strict_types=1);

namespace Osmium\Services\Enquiries\Models;

use Osmium\Core\Library\OsmiumPDO;
use Osmium\Core\Models\Model;

/**
 * Enquiries whose email could not be sent. They are personal data, so they are deleted for good, never soft deleted.
 */
class Enquiry extends Model
{
    protected ?string $sqlDir = __DIR__ . '/sql';

    public function __construct(OsmiumPDO $database)
    {
        parent::__construct(database: $database, tableName: 'enquiries');
    }

    /** @param array{title: string, name: string, email: string, subject: string, message: string} $enquiry */
    public function create(array $enquiry): void
    {
        $this->database->prepare(
            sql: $this->loadSqlFile('enquiry-insert.sql'),
            bindings: [
                ':title' => \mb_substr($enquiry['title'], 0, 100),
                ':name' => \mb_substr($enquiry['name'], 0, 150),
                ':email' => \mb_substr($enquiry['email'], 0, 255),
                ':subject' => \mb_substr($enquiry['subject'], 0, 200),
                ':message' => \mb_strcut($enquiry['message'], 0, 60000),
            ],
        )->execute();
    }

    /** @return array<int, array<string, mixed>> Every kept enquiry, newest first */
    public function listAll(): array
    {
        return $this->database->prepare(sql: $this->loadSqlFile('enquiry-list.sql'), bindings: [])->resultset();
    }

    /** How many kept enquiries are under 30 days old, counted without removing the older ones */
    public function countRecent(): int
    {
        $row = $this->database->prepare(sql: $this->loadSqlFile('enquiry-count-recent.sql'), bindings: [])->single();

        return (int) ($row['total'] ?? 0);
    }

    /** @return array<string, mixed>|null */
    public function getById(int $id): ?array
    {
        return $this->database->prepare(sql: $this->loadSqlFile('enquiry-get.sql'), bindings: [':id' => $id])->single() ?: null;
    }

    public function delete(int $id): void
    {
        $this->database->prepare(sql: $this->loadSqlFile('enquiry-delete.sql'), bindings: [':id' => $id])->execute();
    }

    /** Removes enquiries older than 30 days. Core has no scheduler, so this runs on each submission and list view */
    public function purgeOld(): void
    {
        $this->database->prepare(sql: $this->loadSqlFile('enquiry-purge-old.sql'), bindings: [])->execute();
    }
}
