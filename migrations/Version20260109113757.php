<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260109113757 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_field DROP FOREIGN KEY `FK_8769EE589EEA759`');
        $this->addSql('ALTER TABLE inventory_field ADD CONSTRAINT FK_8769EE589EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE item DROP FOREIGN KEY `FK_1F1B251E9EEA759`');
        $this->addSql('ALTER TABLE item ADD CONSTRAINT FK_1F1B251E9EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE item_field_value DROP FOREIGN KEY `FK_D6B896F9126F525E`');
        $this->addSql('ALTER TABLE item_field_value DROP FOREIGN KEY `FK_D6B896F9443707B0`');
        $this->addSql('ALTER TABLE item_field_value ADD CONSTRAINT FK_D6B896F9126F525E FOREIGN KEY (item_id) REFERENCES item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE item_field_value ADD CONSTRAINT FK_D6B896F9443707B0 FOREIGN KEY (field_id) REFERENCES inventory_field (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_field DROP FOREIGN KEY FK_8769EE589EEA759');
        $this->addSql('ALTER TABLE inventory_field ADD CONSTRAINT `FK_8769EE589EEA759` FOREIGN KEY (inventory_id) REFERENCES inventory (id)');
        $this->addSql('ALTER TABLE item DROP FOREIGN KEY FK_1F1B251E9EEA759');
        $this->addSql('ALTER TABLE item ADD CONSTRAINT `FK_1F1B251E9EEA759` FOREIGN KEY (inventory_id) REFERENCES inventory (id)');
        $this->addSql('ALTER TABLE item_field_value DROP FOREIGN KEY FK_D6B896F9126F525E');
        $this->addSql('ALTER TABLE item_field_value DROP FOREIGN KEY FK_D6B896F9443707B0');
        $this->addSql('ALTER TABLE item_field_value ADD CONSTRAINT `FK_D6B896F9126F525E` FOREIGN KEY (item_id) REFERENCES item (id)');
        $this->addSql('ALTER TABLE item_field_value ADD CONSTRAINT `FK_D6B896F9443707B0` FOREIGN KEY (field_id) REFERENCES inventory_field (id)');
    }
}
