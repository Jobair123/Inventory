<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251216091526 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE inventory_writers (inventory_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_592B2B239EEA759 (inventory_id), INDEX IDX_592B2B23A76ED395 (user_id), PRIMARY KEY (inventory_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE inventory_readers (inventory_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_75A92AF99EEA759 (inventory_id), INDEX IDX_75A92AF9A76ED395 (user_id), PRIMARY KEY (inventory_id, user_id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE inventory_writers ADD CONSTRAINT FK_592B2B239EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE inventory_writers ADD CONSTRAINT FK_592B2B23A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE inventory_readers ADD CONSTRAINT FK_75A92AF99EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE inventory_readers ADD CONSTRAINT FK_75A92AF9A76ED395 FOREIGN KEY (user_id) REFERENCES user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory_writers DROP FOREIGN KEY FK_592B2B239EEA759');
        $this->addSql('ALTER TABLE inventory_writers DROP FOREIGN KEY FK_592B2B23A76ED395');
        $this->addSql('ALTER TABLE inventory_readers DROP FOREIGN KEY FK_75A92AF99EEA759');
        $this->addSql('ALTER TABLE inventory_readers DROP FOREIGN KEY FK_75A92AF9A76ED395');
        $this->addSql('DROP TABLE inventory_writers');
        $this->addSql('DROP TABLE inventory_readers');
    }
}
