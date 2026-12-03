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

namespace App\Service\Dashboard;

use App\Entity\User;
use App\Repository\Messagerie\MessageRepository;
use App\Repository\Support\SupportMessageRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Messages non consultés de la messagerie particulier, pour les pastilles des onglets
 * Annonce / Agences / Service client.
 *
 * Une pastille n'est affichée que si son compteur est > 0.
 */
final class VisiteurUnreadCounter
{
    public function __construct(
        private readonly Security $security,
        private readonly MessageRepository $messageRepository,
        private readonly SupportMessageRepository $supportMessageRepository,
    ) {
    }

    /**
     * @return array{annonce: int, agences: int, support: int}
     */
    public function compute(): array
    {
        $user = $this->security->getUser();

        if (!$user instanceof User || $this->security->isGranted('ROLE_AGENCE') || $this->security->isGranted('ROLE_ADMIN')) {
            return ['annonce' => 0, 'agences' => 0, 'support' => 0];
        }

        return [
            'annonce' => $this->messageRepository->countUnreadForVisiteur($user, true),
            'agences' => $this->messageRepository->countUnreadForVisiteur($user, false),
            'support' => $this->supportMessageRepository->countUnreadForRequester($user),
        ];
    }
}
