<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261223181348 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE quote (id INT AUTO_INCREMENT NOT NULL, car_brand VARCHAR(25) NOT NULL, car_year INT NOT NULL, driver_age INT NOT NULL, postcode VARCHAR(5) NOT NULL, deductible INT NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE quote_result (id INT AUTO_INCREMENT NOT NULL, price DOUBLE PRECISION NOT NULL, quote_id INT NOT NULL, tariff_id INT NOT NULL, INDEX IDX_29D26F50DB805178 (quote_id), INDEX IDX_29D26F5092348FD2 (tariff_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE quote_result ADD CONSTRAINT FK_29D26F50DB805178 FOREIGN KEY (quote_id) REFERENCES quote (id)');
        $this->addSql('ALTER TABLE quote_result ADD CONSTRAINT FK_29D26F5092348FD2 FOREIGN KEY (tariff_id) REFERENCES tariff (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE quote_result DROP FOREIGN KEY FK_29D26F50DB805178');
        $this->addSql('ALTER TABLE quote_result DROP FOREIGN KEY FK_29D26F5092348FD2');
        $this->addSql('DROP TABLE quote');
        $this->addSql('DROP TABLE quote_result');
    }
}
