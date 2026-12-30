<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261230120823 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE claim (id INT AUTO_INCREMENT NOT NULL, damage_type VARCHAR(255) NOT NULL, status VARCHAR(255) NOT NULL, claimed_amount_cents INT NOT NULL, payout_cents INT DEFAULT NULL, damage_date DATE NOT NULL, description VARCHAR(200) DEFAULT NULL, created_at DATETIME NOT NULL, contract_id INT NOT NULL, INDEX IDX_A769DE272576E0FD (contract_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE claim ADD CONSTRAINT FK_A769DE272576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE claim DROP FOREIGN KEY FK_A769DE272576E0FD');
        $this->addSql('DROP TABLE claim');
    }
}
