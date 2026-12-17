<?php

declare(strict_types=1);

namespace VVK\AI\Platform\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261217175956 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE organization_memberships (id UUID NOT NULL, created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, updated_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL, user_id UUID NOT NULL, role VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, organization_id UUID NOT NULL, PRIMARY KEY (id))');
        $this->addSql('CREATE INDEX idx_org_membership_user ON organization_memberships (user_id)');
        $this->addSql('CREATE UNIQUE INDEX uniq_org_membership_user ON organization_memberships (organization_id, user_id)');
        $this->addSql('CREATE INDEX IDX_B606E30D32C8A3DE ON organization_memberships (organization_id)');
        $this->addSql('ALTER TABLE organization_memberships ADD CONSTRAINT FK_B606E30D32C8A3DE FOREIGN KEY (organization_id) REFERENCES organizations (id) ON DELETE CASCADE NOT DEFERRABLE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE organization_memberships DROP CONSTRAINT FK_B606E30D32C8A3DE');
        $this->addSql('DROP TABLE organization_memberships');
    }
}
