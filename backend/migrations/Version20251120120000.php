<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for Organization entity
 */
final class Version20251120120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create organizations table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE organizations (
            id UUID NOT NULL, 
            admin_id UUID NOT NULL, 
            name VARCHAR(255) NOT NULL, 
            address TEXT DEFAULT NULL, 
            phone VARCHAR(50) DEFAULT NULL, 
            email VARCHAR(255) DEFAULT NULL, 
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_427C1C7F642B8210 ON organizations (admin_id)');
        $this->addSql('ALTER TABLE organizations ADD CONSTRAINT FK_427C1C7F642B8210 FOREIGN KEY (admin_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN organizations.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN organizations.admin_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN organizations.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN organizations.updated_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE organizations DROP CONSTRAINT FK_427C1C7F642B8210');
        $this->addSql('DROP TABLE organizations');
    }
}

