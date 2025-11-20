<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for Child entity
 */
final class Version20251120120200 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create children and child_activities tables';
    }

    public function up(Schema $schema): void
    {
        // Create children table
        $this->addSql('CREATE TABLE children (
            id UUID NOT NULL, 
            first_name VARCHAR(100) NOT NULL, 
            last_name VARCHAR(100) NOT NULL, 
            date_of_birth DATE NOT NULL, 
            photo_url VARCHAR(500) DEFAULT NULL, 
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            PRIMARY KEY(id)
        )');
        $this->addSql('COMMENT ON COLUMN children.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN children.date_of_birth IS \'(DC2Type:date_immutable)\'');
        $this->addSql('COMMENT ON COLUMN children.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN children.updated_at IS \'(DC2Type:datetime_immutable)\'');

        // Create child_activities join table
        $this->addSql('CREATE TABLE child_activities (
            child_id UUID NOT NULL, 
            activity_id UUID NOT NULL, 
            PRIMARY KEY(child_id, activity_id)
        )');
        $this->addSql('CREATE INDEX IDX_8D6AB8D7DD62C21B ON child_activities (child_id)');
        $this->addSql('CREATE INDEX IDX_8D6AB8D781C06096 ON child_activities (activity_id)');
        $this->addSql('ALTER TABLE child_activities ADD CONSTRAINT FK_8D6AB8D7DD62C21B FOREIGN KEY (child_id) REFERENCES children (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE child_activities ADD CONSTRAINT FK_8D6AB8D781C06096 FOREIGN KEY (activity_id) REFERENCES activities (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN child_activities.child_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_activities.activity_id IS \'(DC2Type:uuid)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE child_activities DROP CONSTRAINT FK_8D6AB8D7DD62C21B');
        $this->addSql('ALTER TABLE child_activities DROP CONSTRAINT FK_8D6AB8D781C06096');
        $this->addSql('DROP TABLE child_activities');
        $this->addSql('DROP TABLE children');
    }
}

