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

namespace App\Entity\Enum;

enum AdminLogAction: string
{
    case LOGIN = 'login';
    case LOGIN_FAILED = 'login_failed';
    case LOGOUT = 'logout';
    case VIEW = 'view';
    case ACTION = 'action';
    case CREATE = 'create';
    case UPDATE = 'update';
    case DELETE = 'delete';
    case DENIED = 'denied';

    public function label(): string
    {
        return match ($this) {
            self::LOGIN => 'Connexion',
            self::LOGIN_FAILED => 'Échec de connexion',
            self::LOGOUT => 'Déconnexion',
            self::VIEW => 'Consultation',
            self::ACTION => 'Action',
            self::CREATE => 'Création',
            self::UPDATE => 'Modification',
            self::DELETE => 'Suppression',
            self::DENIED => 'Accès refusé',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::LOGIN, self::CREATE => 'success',
            self::LOGIN_FAILED, self::DELETE, self::DENIED => 'danger',
            self::UPDATE => 'warning',
            self::ACTION => 'primary',
            self::LOGOUT, self::VIEW => 'secondary',
        };
    }
}
