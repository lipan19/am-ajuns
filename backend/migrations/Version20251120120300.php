<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for ChildFamilyMember entity
 */
final class Version20251120120300 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create child_family_members table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE child_family_members (
            id UUID NOT NULL, 
            child_id UUID NOT NULL, 
            family_member_id UUID NOT NULL, 
            relationship VARCHAR(50) NOT NULL, 
            can_pickup BOOLEAN NOT NULL, 
            is_primary BOOLEAN NOT NULL, 
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_E66F6D94DD62C21B ON child_family_members (child_id)');
        $this->addSql('CREATE INDEX IDX_E66F6D94C6FCEE7B ON child_family_members (family_member_id)');
        $this->addSql('CREATE UNIQUE INDEX unique_child_family_member ON child_family_members (child_id, family_member_id)');
        $this->addSql('ALTER TABLE child_family_members ADD CONSTRAINT FK_E66F6D94DD62C21B FOREIGN KEY (child_id) REFERENCES children (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE child_family_members ADD CONSTRAINT FK_E66F6D94C6FCEE7B FOREIGN KEY (family_member_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN child_family_members.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.child_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.family_member_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.updated_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE child_family_members DROP CONSTRAINT FK_E66F6D94DD62C21B');
        $this->addSql('ALTER TABLE child_family_members DROP CONSTRAINT FK_E66F6D94C6FCEE7B');
        $this->addSql('DROP TABLE child_family_members');
    }
}

