<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Pickup Request System Migration
 */
final class Version20251121000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create pickup_requests table and add notifications_enabled to staff_activity_assignments';
    }

    public function up(Schema $schema): void
    {
        // Add notifications_enabled column to staff_activity_assignments
        $this->addSql('ALTER TABLE staff_activity_assignments ADD notifications_enabled BOOLEAN DEFAULT FALSE NOT NULL');

        // Create pickup_requests table
        $this->addSql('CREATE TABLE pickup_requests (
            id UUID NOT NULL,
            child_id UUID NOT NULL,
            activity_id UUID NOT NULL,
            requested_by_id UUID NOT NULL,
            request_date DATE NOT NULL,
            requested_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            status VARCHAR(20) NOT NULL,
            completed_at TIMESTAMP(0) WITHOUT TIME ZONE DEFAULT NULL,
            completed_by_id UUID DEFAULT NULL,
            PRIMARY KEY(id)
        )');
        
        $this->addSql('CREATE INDEX IDX_pickup_child ON pickup_requests (child_id)');
        $this->addSql('CREATE INDEX IDX_pickup_activity ON pickup_requests (activity_id)');
        $this->addSql('CREATE INDEX IDX_pickup_requested_by ON pickup_requests (requested_by_id)');
        $this->addSql('CREATE INDEX IDX_pickup_completed_by ON pickup_requests (completed_by_id)');
        $this->addSql('CREATE UNIQUE INDEX unique_child_activity_date ON pickup_requests (child_id, activity_id, request_date)');
        
        $this->addSql('ALTER TABLE pickup_requests ADD CONSTRAINT FK_pickup_child FOREIGN KEY (child_id) REFERENCES children (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE pickup_requests ADD CONSTRAINT FK_pickup_activity FOREIGN KEY (activity_id) REFERENCES activities (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE pickup_requests ADD CONSTRAINT FK_pickup_requested_by FOREIGN KEY (requested_by_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('ALTER TABLE pickup_requests ADD CONSTRAINT FK_pickup_completed_by FOREIGN KEY (completed_by_id) REFERENCES "user" (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        
        $this->addSql('COMMENT ON COLUMN pickup_requests.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.child_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.activity_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.requested_by_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.completed_by_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.request_date IS \'(DC2Type:date_immutable)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.requested_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.completed_at IS \'(DC2Type:datetime_immutable)\'');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE pickup_requests');
        $this->addSql('ALTER TABLE staff_activity_assignments DROP notifications_enabled');
    }
}

