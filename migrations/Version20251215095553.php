<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251215095553 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory ADD owner_id INT NOT NULL');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A367E3C61F9 FOREIGN KEY (owner_id) REFERENCES user (id)');
        $this->addSql('CREATE INDEX IDX_B12D4A367E3C61F9 ON inventory (owner_id)');
        $this->addSql('ALTER TABLE user ADD avatar_url VARCHAR(255) DEFAULT NULL, ADD oauth_provider VARCHAR(50) DEFAULT NULL, ADD oauth_id VARCHAR(255) DEFAULT NULL, ADD phone VARCHAR(20) DEFAULT NULL, ADD address VARCHAR(255) DEFAULT NULL, CHANGE password password VARCHAR(255) DEFAULT NULL, CHANGE status status VARCHAR(20) NOT NULL, CHANGE created_at created_at DATETIME NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory DROP FOREIGN KEY FK_B12D4A367E3C61F9');
        $this->addSql('DROP INDEX IDX_B12D4A367E3C61F9 ON inventory');
        $this->addSql('ALTER TABLE inventory DROP owner_id');
        $this->addSql('ALTER TABLE user DROP avatar_url, DROP oauth_provider, DROP oauth_id, DROP phone, DROP address, CHANGE password password VARCHAR(255) NOT NULL, CHANGE status status TINYINT NOT NULL, CHANGE created_at created_at DATETIME DEFAULT NULL');
    }
}
