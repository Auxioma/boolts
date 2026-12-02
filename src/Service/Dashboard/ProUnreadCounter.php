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
use App\Repository\AgencyNotificationRepository;
use App\Repository\Messagerie\MessageRepository;
use App\Repository\Support\SupportMessageRepository;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Éléments non consultés du dashboard pro, pour les pastilles de notification :
 * notifications non lues, messages non lus des onglets Annonce / Contact / Service client.
 *
 * Une pastille n'est affichée que si son compteur est > 0.
 */
final class ProUnreadCounter
{
    /** @var array{annonce: int, contact: int, support: int, messagerie: int, notifications: int}|null */
    private ?array $counts = null;

    public function __construct(
        private readonly Security $security,
        private readonly MessageRepository $messageRepository,
        private readonly SupportMessageRepository $supportMessageRepository,
        private readonly AgencyNotificationRepository $notificationRepository,
    ) {
    }

    /**
     * @return array{annonce: int, contact: int, support: int, messagerie: int, notifications: int}
     */
    public function getCounts(): array
    {
        return $this->counts ??= $this->compute();
    }

    /**
     * Recalcule les compteurs (ignore la valeur mémorisée pendant la requête).
     *
     * @return array{annonce: int, contact: int, support: int, messagerie: int, notifications: int}
     */
    public function compute(): array
    {
        $user = $this->security->getUser();

        if (!$user instanceof User || !$this->security->isGranted('ROLE_AGENCE')) {
            return ['annonce' => 0, 'contact' => 0, 'support' => 0, 'messagerie' => 0, 'notifications' => 0];
        }

        $annonce = $this->messageRepository->countUnreadForAgence($user, true);
        $contact = $this->messageRepository->countUnreadForAgence($user, false);
        $support = $this->supportMessageRepository->countUnreadForRequester($user);

        return [
            'annonce' => $annonce,
            'contact' => $contact,
            'support' => $support,
            'messagerie' => $annonce + $contact + $support,
            'notifications' => $this->notificationRepository->countUnreadForAgency($user),
        ];
    }
}
