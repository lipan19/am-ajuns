<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for Activity entity
 */
final class Version20251120120100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create activities table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE activities (
            id UUID NOT NULL, 
            organization_id UUID NOT NULL, 
            name VARCHAR(255) NOT NULL, 
            description TEXT DEFAULT NULL, 
            location VARCHAR(255) DEFAULT NULL, 
            schedule JSON DEFAULT NULL, 
            is_active BOOLEAN NOT NULL, 
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_B5F1AFE532C8A3DE ON activities (organization_id)');
        $this->addSql('ALTER TABLE activities ADD CONSTRAINT FK_B5F1AFE532C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN activities.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN activities.organization_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN activities.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN activities.updated_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE activities DROP CONSTRAINT FK_B5F1AFE532C8A3DE');
        $this->addSql('DROP TABLE activities');
    }
}

