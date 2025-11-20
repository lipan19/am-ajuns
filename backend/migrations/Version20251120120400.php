<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Migration for StaffActivityAssignment entity
 */
final class Version20251120120400 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create staff_activity_assignments table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE staff_activity_assignments (
            id UUID NOT NULL, 
            staff_id UUID NOT NULL, 
            activity_id UUID NOT NULL, 
            is_notifications_active BOOLEAN NOT NULL, 
            notification_start_time TIME(0) WITHOUT TIME ZONE DEFAULT NULL, 
            notification_end_time TIME(0) WITHOUT TIME ZONE DEFAULT NULL, 
            assigned_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, 
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_F4E6A9D1D4D57CD ON staff_activity_assignments (staff_id)');
        $this->addSql('CREATE INDEX IDX_F4E6A9D181C06096 ON staff_activity_assignments (activity_id)');
        $this->addSql('CREATE UNIQUE INDEX unique_staff_activity ON staff_activity_assignments (staff_id, activity_id)');
        $this->addSql('ALTER TABLE staff_activity_assignments ADD CONSTRAINT FK_F4E6A9D1D4D57CD FOREIGN KEY (staff_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE staff_activity_assignments ADD CONSTRAINT FK_F4E6A9D181C06096 FOREIGN KEY (activity_id) REFERENCES activities (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.staff_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.activity_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.notification_start_time IS \'(DC2Type:time_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.notification_end_time IS \'(DC2Type:time_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.assigned_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.updated_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE staff_activity_assignments DROP CONSTRAINT FK_F4E6A9D1D4D57CD');
        $this->addSql('ALTER TABLE staff_activity_assignments DROP CONSTRAINT FK_F4E6A9D181C06096');
        $this->addSql('DROP TABLE staff_activity_assignments');
    }
}

