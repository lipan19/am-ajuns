<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251121135024 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('COMMENT ON COLUMN activities.id IS \'\'');
        $this->addSql('COMMENT ON COLUMN activities.organization_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN activities.created_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN activities.updated_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.id IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.child_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.family_member_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.created_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.updated_at IS \'\'');
        $this->addSql('ALTER INDEX idx_e66f6d94dd62c21b RENAME TO IDX_DA0ED72ADD62C21B');
        $this->addSql('ALTER INDEX idx_e66f6d94c6fcee7b RENAME TO IDX_DA0ED72ABC594993');
        $this->addSql('ALTER TABLE children DROP date_of_birth');
        $this->addSql('COMMENT ON COLUMN children.id IS \'\'');
        $this->addSql('COMMENT ON COLUMN children.created_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN children.updated_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_activities.child_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN child_activities.activity_id IS \'\'');
        $this->addSql('ALTER INDEX idx_8d6ab8d7dd62c21b RENAME TO IDX_512E518EDD62C21B');
        $this->addSql('ALTER INDEX idx_8d6ab8d781c06096 RENAME TO IDX_512E518E81C06096');
        $this->addSql('COMMENT ON COLUMN organizations.id IS \'\'');
        $this->addSql('COMMENT ON COLUMN organizations.admin_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN organizations.created_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN organizations.updated_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN password_reset_token.expires_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN password_reset_token.created_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.id IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.child_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.activity_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.requested_by_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.request_date IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.requested_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.completed_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.completed_by_id IS \'\'');
        $this->addSql('ALTER INDEX idx_pickup_child RENAME TO IDX_D38D2B02DD62C21B');
        $this->addSql('ALTER INDEX idx_pickup_activity RENAME TO IDX_D38D2B0281C06096');
        $this->addSql('ALTER INDEX idx_pickup_requested_by RENAME TO IDX_D38D2B024DA1E751');
        $this->addSql('ALTER INDEX idx_pickup_completed_by RENAME TO IDX_D38D2B0285ECDE76');
        $this->addSql('ALTER TABLE staff_activity_assignments ALTER notifications_enabled DROP DEFAULT');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.id IS \'\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.staff_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.activity_id IS \'\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.notification_start_time IS \'\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.notification_end_time IS \'\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.assigned_at IS \'\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.updated_at IS \'\'');
        $this->addSql('ALTER INDEX idx_f4e6a9d1d4d57cd RENAME TO IDX_5564FB41D4D57CD');
        $this->addSql('ALTER INDEX idx_f4e6a9d181c06096 RENAME TO IDX_5564FB4181C06096');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('COMMENT ON COLUMN activities.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN activities.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN activities.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN activities.organization_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_activities.child_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_activities.activity_id IS \'(DC2Type:uuid)\'');
        $this->addSql('ALTER INDEX idx_512e518edd62c21b RENAME TO idx_8d6ab8d7dd62c21b');
        $this->addSql('ALTER INDEX idx_512e518e81c06096 RENAME TO idx_8d6ab8d781c06096');
        $this->addSql('COMMENT ON COLUMN child_family_members.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.child_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN child_family_members.family_member_id IS \'(DC2Type:uuid)\'');
        $this->addSql('ALTER INDEX idx_da0ed72abc594993 RENAME TO idx_e66f6d94c6fcee7b');
        $this->addSql('ALTER INDEX idx_da0ed72add62c21b RENAME TO idx_e66f6d94dd62c21b');
        $this->addSql('ALTER TABLE children ADD date_of_birth DATE NOT NULL');
        $this->addSql('COMMENT ON COLUMN children.date_of_birth IS \'(DC2Type:date_immutable)\'');
        $this->addSql('COMMENT ON COLUMN children.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN children.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN children.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN organizations.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN organizations.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN organizations.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN organizations.admin_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN password_reset_token.expires_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN password_reset_token.created_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.request_date IS \'(DC2Type:date_immutable)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.requested_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.completed_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.child_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.activity_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.requested_by_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN pickup_requests.completed_by_id IS \'(DC2Type:uuid)\'');
        $this->addSql('ALTER INDEX idx_d38d2b0281c06096 RENAME TO idx_pickup_activity');
        $this->addSql('ALTER INDEX idx_d38d2b02dd62c21b RENAME TO idx_pickup_child');
        $this->addSql('ALTER INDEX idx_d38d2b0285ecde76 RENAME TO idx_pickup_completed_by');
        $this->addSql('ALTER INDEX idx_d38d2b024da1e751 RENAME TO idx_pickup_requested_by');
        $this->addSql('ALTER TABLE staff_activity_assignments ALTER notifications_enabled SET DEFAULT false');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.notification_start_time IS \'(DC2Type:time_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.notification_end_time IS \'(DC2Type:time_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.assigned_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.updated_at IS \'(DC2Type:datetime_immutable)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.staff_id IS \'(DC2Type:uuid)\'');
        $this->addSql('COMMENT ON COLUMN staff_activity_assignments.activity_id IS \'(DC2Type:uuid)\'');
        $this->addSql('ALTER INDEX idx_5564fb4181c06096 RENAME TO idx_f4e6a9d181c06096');
        $this->addSql('ALTER INDEX idx_5564fb41d4d57cd RENAME TO idx_f4e6a9d1d4d57cd');
    }
}
