<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251215075706 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE item_field_value (id INT AUTO_INCREMENT NOT NULL, value LONGTEXT NOT NULL, created_at DATETIME NOT NULL, item_id INT NOT NULL, field_id INT NOT NULL, INDEX IDX_D6B896F9126F525E (item_id), INDEX IDX_D6B896F9443707B0 (field_id), UNIQUE INDEX UNIQ_ITEM_FIELD (item_id, field_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE item_field_value ADD CONSTRAINT FK_D6B896F9126F525E FOREIGN KEY (item_id) REFERENCES item (id)');
        $this->addSql('ALTER TABLE item_field_value ADD CONSTRAINT FK_D6B896F9443707B0 FOREIGN KEY (field_id) REFERENCES inventory_field (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE item_field_value DROP FOREIGN KEY FK_D6B896F9126F525E');
        $this->addSql('ALTER TABLE item_field_value DROP FOREIGN KEY FK_D6B896F9443707B0');
        $this->addSql('DROP TABLE item_field_value');
    }
}
