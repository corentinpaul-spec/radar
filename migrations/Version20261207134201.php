<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261207134201 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Votes « j\'aime » sur les liens, compteur de votes, journal des tops hebdo envoyés';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE link_like (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, liked_at DATETIME NOT NULL, link_id INTEGER NOT NULL, liked_by_id INTEGER NOT NULL, CONSTRAINT FK_1D24D21AADA40271 FOREIGN KEY (link_id) REFERENCES link (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_1D24D21AB4622EC2 FOREIGN KEY (liked_by_id) REFERENCES "user" (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_LINK_LIKE_LINK_USER ON link_like (link_id, liked_by_id)');
        $this->addSql('CREATE INDEX IDX_1D24D21AADA40271 ON link_like (link_id)');
        $this->addSql('CREATE INDEX IDX_1D24D21AB4622EC2 ON link_like (liked_by_id)');
        $this->addSql('CREATE TABLE weekly_top (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, week_start DATE NOT NULL, sent_at DATETIME NOT NULL, link_count INTEGER NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_WEEKLY_TOP_WEEK ON weekly_top (week_start)');
        $this->addSql('CREATE TEMPORARY TABLE __temp__link AS SELECT id, url, context, posted_at, posted_by_id, source_type, preview_status, title, description, image_url, site_name, normalized_url, seeded, announced_at, author, published_at, image_path, favicon_path, github_stars, github_language, preview_fetched_at, source_id, channel, description_origin, ai_classified_at, ai_attempted_at, is_skill, skill_origin FROM link');
        $this->addSql('DROP TABLE link');
        $this->addSql('CREATE TABLE link (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, url VARCHAR(2048) NOT NULL, context VARCHAR(500) DEFAULT NULL, posted_at DATETIME NOT NULL, posted_by_id INTEGER NOT NULL, source_type VARCHAR(20) DEFAULT \'article\' NOT NULL, preview_status VARCHAR(20) DEFAULT \'pending\' NOT NULL, title VARCHAR(255) DEFAULT NULL, description VARCHAR(500) DEFAULT NULL, image_url VARCHAR(2048) DEFAULT NULL, site_name VARCHAR(255) DEFAULT NULL, normalized_url VARCHAR(2048) DEFAULT \'\' NOT NULL, seeded BOOLEAN DEFAULT 0 NOT NULL, announced_at DATETIME DEFAULT NULL, author VARCHAR(255) DEFAULT NULL, published_at DATETIME DEFAULT NULL, image_path VARCHAR(100) DEFAULT NULL, favicon_path VARCHAR(100) DEFAULT NULL, github_stars INTEGER DEFAULT NULL, github_language VARCHAR(50) DEFAULT NULL, preview_fetched_at DATETIME DEFAULT NULL, source_id INTEGER DEFAULT NULL, channel VARCHAR(20) DEFAULT NULL, description_origin VARCHAR(20) DEFAULT NULL, ai_classified_at DATETIME DEFAULT NULL, ai_attempted_at DATETIME DEFAULT NULL, is_skill BOOLEAN DEFAULT 0 NOT NULL, skill_origin VARCHAR(20) DEFAULT NULL, like_count INTEGER DEFAULT 0 NOT NULL, CONSTRAINT FK_36AC99F15A6D2235 FOREIGN KEY (posted_by_id) REFERENCES user (id) ON UPDATE NO ACTION ON DELETE NO ACTION NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_36AC99F1953C1C61 FOREIGN KEY (source_id) REFERENCES source (id) ON UPDATE NO ACTION ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO link (id, url, context, posted_at, posted_by_id, source_type, preview_status, title, description, image_url, site_name, normalized_url, seeded, announced_at, author, published_at, image_path, favicon_path, github_stars, github_language, preview_fetched_at, source_id, channel, description_origin, ai_classified_at, ai_attempted_at, is_skill, skill_origin) SELECT id, url, context, posted_at, posted_by_id, source_type, preview_status, title, description, image_url, site_name, normalized_url, seeded, announced_at, author, published_at, image_path, favicon_path, github_stars, github_language, preview_fetched_at, source_id, channel, description_origin, ai_classified_at, ai_attempted_at, is_skill, skill_origin FROM __temp__link');
        $this->addSql('DROP TABLE __temp__link');
        $this->addSql('CREATE INDEX IDX_36AC99F1953C1C61 ON link (source_id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_LINK_NORMALIZED_URL ON link (normalized_url)');
        $this->addSql('CREATE INDEX IDX_LINK_POSTED_AT ON link (posted_at)');
        $this->addSql('CREATE INDEX IDX_36AC99F15A6D2235 ON link (posted_by_id)');
        $this->addSql('CREATE INDEX IDX_LINK_PREVIEW_FETCHED_AT ON link (preview_fetched_at)');
        $this->addSql('CREATE INDEX IDX_LINK_LIKE_COUNT ON link (like_count)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE link_like');
        $this->addSql('DROP TABLE weekly_top');
        $this->addSql('CREATE TEMPORARY TABLE __temp__link AS SELECT id, url, normalized_url, context, posted_at, source_type, preview_status, title, description, description_origin, image_url, site_name, author, published_at, image_path, favicon_path, github_stars, github_language, preview_fetched_at, seeded, announced_at, ai_classified_at, ai_attempted_at, is_skill, skill_origin, channel, posted_by_id, source_id FROM link');
        $this->addSql('DROP TABLE link');
        $this->addSql('CREATE TABLE link (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, url VARCHAR(2048) NOT NULL, normalized_url VARCHAR(2048) DEFAULT \'\' NOT NULL, context VARCHAR(500) DEFAULT NULL, posted_at DATETIME NOT NULL, source_type VARCHAR(20) DEFAULT \'article\' NOT NULL, preview_status VARCHAR(20) DEFAULT \'pending\' NOT NULL, title VARCHAR(255) DEFAULT NULL, description VARCHAR(500) DEFAULT NULL, description_origin VARCHAR(20) DEFAULT NULL, image_url VARCHAR(2048) DEFAULT NULL, site_name VARCHAR(255) DEFAULT NULL, author VARCHAR(255) DEFAULT NULL, published_at DATETIME DEFAULT NULL, image_path VARCHAR(100) DEFAULT NULL, favicon_path VARCHAR(100) DEFAULT NULL, github_stars INTEGER DEFAULT NULL, github_language VARCHAR(50) DEFAULT NULL, preview_fetched_at DATETIME DEFAULT NULL, seeded BOOLEAN DEFAULT 0 NOT NULL, announced_at DATETIME DEFAULT NULL, ai_classified_at DATETIME DEFAULT NULL, ai_attempted_at DATETIME DEFAULT NULL, is_skill BOOLEAN DEFAULT 0 NOT NULL, skill_origin VARCHAR(20) DEFAULT NULL, channel VARCHAR(20) DEFAULT NULL, posted_by_id INTEGER NOT NULL, source_id INTEGER DEFAULT NULL, CONSTRAINT FK_36AC99F15A6D2235 FOREIGN KEY (posted_by_id) REFERENCES "user" (id) ON DELETE RESTRICT NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_36AC99F1953C1C61 FOREIGN KEY (source_id) REFERENCES source (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('INSERT INTO link (id, url, normalized_url, context, posted_at, source_type, preview_status, title, description, description_origin, image_url, site_name, author, published_at, image_path, favicon_path, github_stars, github_language, preview_fetched_at, seeded, announced_at, ai_classified_at, ai_attempted_at, is_skill, skill_origin, channel, posted_by_id, source_id) SELECT id, url, normalized_url, context, posted_at, source_type, preview_status, title, description, description_origin, image_url, site_name, author, published_at, image_path, favicon_path, github_stars, github_language, preview_fetched_at, seeded, announced_at, ai_classified_at, ai_attempted_at, is_skill, skill_origin, channel, posted_by_id, source_id FROM __temp__link');
        $this->addSql('DROP TABLE __temp__link');
        $this->addSql('CREATE INDEX IDX_LINK_POSTED_AT ON link (posted_at)');
        $this->addSql('CREATE INDEX IDX_LINK_PREVIEW_FETCHED_AT ON link (preview_fetched_at)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_LINK_NORMALIZED_URL ON link (normalized_url)');
        $this->addSql('CREATE INDEX IDX_36AC99F15A6D2235 ON link (posted_by_id)');
        $this->addSql('CREATE INDEX IDX_36AC99F1953C1C61 ON link (source_id)');
    }
}
