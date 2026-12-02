<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261202071106 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Channels Google Chat d\'annonce et règles de routage (défaut général, défaut RSS, type de source)';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE announcement_channel (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, name VARCHAR(100) NOT NULL, webhook_url VARCHAR(2048) NOT NULL, created_at DATETIME NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_ANNOUNCEMENT_CHANNEL_NAME ON announcement_channel (name)');
        $this->addSql('CREATE TABLE announcement_rule (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, target VARCHAR(20) NOT NULL, channel_id INTEGER NOT NULL, CONSTRAINT FK_6AE9A49072F5A1AA FOREIGN KEY (channel_id) REFERENCES announcement_channel (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_ANNOUNCEMENT_RULE_TARGET ON announcement_rule (target)');
        $this->addSql('CREATE INDEX IDX_6AE9A49072F5A1AA ON announcement_rule (channel_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE announcement_channel');
        $this->addSql('DROP TABLE announcement_rule');
    }
}
