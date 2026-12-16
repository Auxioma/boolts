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
 * Journal des actions du back-office, en ajout seul.
 */
final class Version20261216100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création de la table admin_log (journal des administrateurs) et des triggers qui interdisent de la modifier ou de l’effacer.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE admin_log (id BIGINT AUTO_INCREMENT NOT NULL, created_at DATETIME NOT NULL, request_id VARCHAR(32) NOT NULL, action VARCHAR(20) NOT NULL, description VARCHAR(500) NOT NULL, admin_id INT DEFAULT NULL, admin_email VARCHAR(250) DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(512) DEFAULT NULL, http_method VARCHAR(10) DEFAULT NULL, url LONGTEXT DEFAULT NULL, status_code INT DEFAULT NULL, entity_type VARCHAR(100) DEFAULT NULL, entity_id VARCHAR(64) DEFAULT NULL, changes JSON DEFAULT NULL, INDEX idx_admin_log_created_at (created_at), INDEX idx_admin_log_admin (admin_email, created_at), INDEX idx_admin_log_entity (entity_type, entity_id), INDEX idx_admin_log_request (request_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 ENGINE = InnoDB');
        $this->addSql("CREATE TRIGGER admin_log_no_update BEFORE UPDATE ON admin_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admin_log est en ajout seul : UPDATE interdit.'");
        $this->addSql("CREATE TRIGGER admin_log_no_delete BEFORE DELETE ON admin_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admin_log est en ajout seul : DELETE interdit.'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Le journal d’administration ne doit pas pouvoir être supprimé.');
    }
}
