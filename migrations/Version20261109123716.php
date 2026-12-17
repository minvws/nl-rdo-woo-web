<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261109123716 extends AbstractMigration
{
    public function preUp(Schema $schema): void
    {
        $count = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM document WHERE publication_context IS NULL');

        $this->abortIf(
            $count > 0,
            sprintf('Cannot make document.publication_context non-nullable: %d document row(s) still have a NULL publication_context.', $count),
        );
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE document ALTER publication_context SET NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE document ALTER publication_context DROP NOT NULL');
    }
}
