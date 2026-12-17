<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261114102050 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Exempt existing documents from mandatory public links and require them for new documents';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE document ADD public_links_mandatory BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE document ALTER public_links_mandatory SET DEFAULT true');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE document DROP public_links_mandatory');
    }
}
