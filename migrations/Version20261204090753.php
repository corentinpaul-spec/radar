<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261204090753 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Mot de passe provisoire à changer par le membre à sa prochaine connexion';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE user ADD COLUMN password_change_required BOOLEAN DEFAULT 0 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TEMPORARY TABLE __temp__user AS SELECT id, email, roles, password, extension_key_hash, extension_key_created_at, extension_key_last_used_at, team, admin, active FROM "user"');
        $this->addSql('DROP TABLE "user"');
        $this->addSql('CREATE TABLE "user" (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL, extension_key_hash VARCHAR(64) DEFAULT NULL, extension_key_created_at DATETIME DEFAULT NULL, extension_key_last_used_at DATETIME DEFAULT NULL, team VARCHAR(255) DEFAULT NULL, admin BOOLEAN DEFAULT 0 NOT NULL, active BOOLEAN DEFAULT 1 NOT NULL)');
        $this->addSql('INSERT INTO "user" (id, email, roles, password, extension_key_hash, extension_key_created_at, extension_key_last_used_at, team, admin, active) SELECT id, email, roles, password, extension_key_hash, extension_key_created_at, extension_key_last_used_at, team, admin, active FROM __temp__user');
        $this->addSql('DROP TABLE __temp__user');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON "user" (email)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_USER_EXTENSION_KEY_HASH ON "user" (extension_key_hash)');
    }
}
