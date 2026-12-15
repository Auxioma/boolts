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
 * Tickets « Service client » (agence ↔ administration).
 */
final class Version20261201150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des tables support_ticket et support_message (service client agence).';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE support_ticket (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(20) NOT NULL, closed_at DATETIME DEFAULT NULL, last_message_at DATETIME DEFAULT NULL, last_message_preview VARCHAR(255) DEFAULT NULL, created_at DATETIME DEFAULT NULL, agence_id INT NOT NULL, INDEX IDX_1F5A4D53D725330D (agence_id), INDEX IDX_SUPPORT_TICKET_AGENCE_LAST (agence_id, last_message_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 ENGINE = InnoDB');
        $this->addSql('CREATE TABLE support_message (id INT AUTO_INCREMENT NOT NULL, from_admin TINYINT NOT NULL, content LONGTEXT NOT NULL, read_at DATETIME DEFAULT NULL, created_at DATETIME DEFAULT NULL, ticket_id INT NOT NULL, sender_id INT DEFAULT NULL, INDEX IDX_B883883700047D2 (ticket_id), INDEX IDX_B883883F624B39D (sender_id), INDEX IDX_SUPPORT_MESSAGE_UNREAD (ticket_id, from_admin, read_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 ENGINE = InnoDB');
        $this->addSql('ALTER TABLE support_ticket ADD CONSTRAINT FK_1F5A4D53D725330D FOREIGN KEY (agence_id) REFERENCES `utilisateur` (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE support_message ADD CONSTRAINT FK_B883883700047D2 FOREIGN KEY (ticket_id) REFERENCES support_ticket (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE support_message ADD CONSTRAINT FK_B883883F624B39D FOREIGN KEY (sender_id) REFERENCES `utilisateur` (id) ON DELETE SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE support_message DROP FOREIGN KEY FK_B883883700047D2');
        $this->addSql('ALTER TABLE support_message DROP FOREIGN KEY FK_B883883F624B39D');
        $this->addSql('ALTER TABLE support_ticket DROP FOREIGN KEY FK_1F5A4D53D725330D');
        $this->addSql('DROP TABLE support_message');
        $this->addSql('DROP TABLE support_ticket');
    }
}
