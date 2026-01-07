<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251215062747 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE item (id INT AUTO_INCREMENT NOT NULL, custom_id VARCHAR(100) NOT NULL, created_at DATETIME NOT NULL, version INT NOT NULL, inventory_id INT NOT NULL, created_by_id INT NOT NULL, INDEX IDX_1F1B251E9EEA759 (inventory_id), INDEX IDX_1F1B251EB03A8386 (created_by_id), UNIQUE INDEX UNIQ_ITEM_CUSTOMID_PER_INVENTORY (inventory_id, custom_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE item ADD CONSTRAINT FK_1F1B251E9EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id)');
        $this->addSql('ALTER TABLE item ADD CONSTRAINT FK_1F1B251EB03A8386 FOREIGN KEY (created_by_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE inventory_field ADD inventory_id INT NOT NULL');
        $this->addSql('ALTER TABLE inventory_field ADD CONSTRAINT FK_8769EE589EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id)');
        $this->addSql('CREATE INDEX IDX_8769EE589EEA759 ON inventory_field (inventory_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE item DROP FOREIGN KEY FK_1F1B251E9EEA759');
        $this->addSql('ALTER TABLE item DROP FOREIGN KEY FK_1F1B251EB03A8386');
        $this->addSql('DROP TABLE item');
        $this->addSql('ALTER TABLE inventory_field DROP FOREIGN KEY FK_8769EE589EEA759');
        $this->addSql('DROP INDEX IDX_8769EE589EEA759 ON inventory_field');
        $this->addSql('ALTER TABLE inventory_field DROP inventory_id');
    }
}
