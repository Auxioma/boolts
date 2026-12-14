<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 *
 * Ce code source est la propriété exclusive de Auxioma Web Agency et Pastelit Co.
 * Toute reproduction, modification, distribution ou utilisation sans autorisation préalable est interdite.
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Slider « Achetez. Louez. Partout. » de l’accueil.
 */
final class Version20261214150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table home_slide (slider de l’accueil composé dans le back-office).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE home_slide (id INT AUTO_INCREMENT NOT NULL, country VARCHAR(2) NOT NULL, slide_row VARCHAR(10) NOT NULL, position INT NOT NULL, name VARCHAR(120) NOT NULL, active TINYINT NOT NULL, link_page VARCHAR(50) DEFAULT NULL, link_url VARCHAR(255) DEFAULT NULL, content JSON NOT NULL, INDEX idx_home_slide_country_row (country, slide_row, position), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE home_slide');
    }
}
