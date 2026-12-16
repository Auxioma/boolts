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

namespace App\Service\AdminLog;

use Doctrine\DBAL\Connection;

/**
 * Triggers MySQL qui refusent toute modification ou suppression de lignes dans
 * admin_log, y compris par une requête SQL directe.
 */
final class AdminLogProtection
{
    private const array TRIGGERS = [
        'admin_log_no_update' => 'UPDATE',
        'admin_log_no_delete' => 'DELETE',
    ];

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @return int nombre de triggers créés (0 si la protection était déjà en place)
     */
    public function install(): int
    {
        $existing = $this->connection->fetchFirstColumn(
            'SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA = DATABASE()',
        );
        $created = 0;

        foreach (self::TRIGGERS as $name => $operation) {
            if (\in_array($name, $existing, true)) {
                continue;
            }

            $this->connection->executeStatement(\sprintf(
                "CREATE TRIGGER %s BEFORE %s ON admin_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'admin_log est en ajout seul : %s interdit.'",
                $name,
                $operation,
                $operation,
            ));
            ++$created;
        }

        return $created;
    }
}
