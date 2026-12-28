<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261228125606 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE contract (id INT AUTO_INCREMENT NOT NULL, contract_number VARCHAR(255) NOT NULL, yearly_premium INT NOT NULL, payment_interval INT NOT NULL, status VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, customer_id INT NOT NULL, tariff_id INT NOT NULL, UNIQUE INDEX UNIQ_E98F2859AAD0FA19 (contract_number), INDEX IDX_E98F28599395C3F3 (customer_id), INDEX IDX_E98F285992348FD2 (tariff_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE contract_number_sequence (id INT AUTO_INCREMENT NOT NULL, year INT NOT NULL, last_number INT NOT NULL, UNIQUE INDEX UNIQ_1CA5F2EBB827337 (year), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE customer (id INT AUTO_INCREMENT NOT NULL, first_name VARCHAR(25) NOT NULL, last_name VARCHAR(25) DEFAULT NULL, phone VARCHAR(255) NOT NULL, email VARCHAR(25) DEFAULT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE installment (id INT AUTO_INCREMENT NOT NULL, amount_cents INT NOT NULL, due_date DATE NOT NULL, paid TINYINT NOT NULL, contract_id INT NOT NULL, INDEX IDX_4B778ACD2576E0FD (contract_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F28599395C3F3 FOREIGN KEY (customer_id) REFERENCES customer (id)');
        $this->addSql('ALTER TABLE contract ADD CONSTRAINT FK_E98F285992348FD2 FOREIGN KEY (tariff_id) REFERENCES tariff (id)');
        $this->addSql('ALTER TABLE installment ADD CONSTRAINT FK_4B778ACD2576E0FD FOREIGN KEY (contract_id) REFERENCES contract (id)');
        $this->addSql('ALTER TABLE tariff ADD remaining_contingent INT DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE contract DROP FOREIGN KEY FK_E98F28599395C3F3');
        $this->addSql('ALTER TABLE contract DROP FOREIGN KEY FK_E98F285992348FD2');
        $this->addSql('ALTER TABLE installment DROP FOREIGN KEY FK_4B778ACD2576E0FD');
        $this->addSql('DROP TABLE contract');
        $this->addSql('DROP TABLE contract_number_sequence');
        $this->addSql('DROP TABLE customer');
        $this->addSql('DROP TABLE installment');
        $this->addSql('ALTER TABLE tariff DROP remaining_contingent');
    }
}
