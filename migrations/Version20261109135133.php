<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

use function implode;
use function sprintf;

final class Version20261109135133 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Generate document.document_number from publication_context and document_id';
    }

    public function preUp(Schema $schema): void
    {
        $count = (int) $this->connection->fetchOne(
            "SELECT COUNT(*) FROM document WHERE document_number IS DISTINCT FROM lower(publication_context || '-' || document_id)",
        );
        if ($count === 0) {
            return;
        }

        /** @var list<array{id: string, document_number: string, expected: string}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            "SELECT id, document_number, lower(publication_context || '-' || document_id) AS expected
            FROM document
            WHERE document_number IS DISTINCT FROM lower(publication_context || '-' || document_id)
            ORDER BY document_number
            LIMIT 20",
        );

        $lines = [];
        foreach ($rows as $row) {
            $lines[] = sprintf('- %s: "%s", expected "%s"', $row['id'], $row['document_number'], $row['expected']);
        }

        $this->abortIf(true, sprintf(
            "Cannot generate document.document_number: %d document row(s) have a document_number that is not exactly lower(publication_context || '-' || document_id) (first 20 shown):\n%s",
            $count,
            implode("\n", $lines),
        ));
    }

    public function up(Schema $schema): void
    {
        // Postgres cannot turn an existing column into a generated column, so the column (and its indexes) is recreated.
        $this->addSql('ALTER TABLE document DROP COLUMN document_number');
        $this->addSql("ALTER TABLE document ADD COLUMN document_number TEXT GENERATED ALWAYS AS (lower(publication_context || '-' || document_id)) STORED NOT NULL");
        $this->addSql('CREATE INDEX IDX_D8698A7628F2AE32 ON document (document_number)');
        $this->addSql('CREATE UNIQUE INDEX lower_case_document_nr ON document (lower(document_number))');
    }

    public function down(Schema $schema): void
    {
        // preUp guaranteed the original values equal the generated expression, so the stored values are kept as-is.
        $this->addSql('ALTER TABLE document ALTER COLUMN document_number DROP EXPRESSION');
    }
}
