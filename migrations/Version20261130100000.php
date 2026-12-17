<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261130100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename ROLE_SUPER_ADMIN to ROLE_TENANT_ADMIN';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE "user" SET roles = REPLACE(roles::text, '"ROLE_SUPER_ADMIN"', '"ROLE_TENANT_ADMIN"')::jsonb WHERE roles @> '["ROLE_SUPER_ADMIN"]'
        SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            UPDATE "user" SET roles = REPLACE(roles::text, '"ROLE_TENANT_ADMIN"', '"ROLE_SUPER_ADMIN"')::jsonb WHERE roles @> '["ROLE_TENANT_ADMIN"]'
        SQL);
    }
}
