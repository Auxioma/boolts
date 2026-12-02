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

namespace App\Twig\Components\Messagerie;

use App\Entity\Support\SupportMessage;
use App\Entity\Support\SupportTicket;
use App\Entity\User;
use App\Repository\Support\SupportMessageRepository;
use App\Service\Support\SupportTicketManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\TwigComponent\Attribute\PostMount;

/**
 * Fil d'un ticket « Service client », côté agence ou particulier (rafraîchi par polling).
 * Les réponses de l'administration sont marquées comme lues à l'ouverture
 * puis à chaque rafraîchissement. Un ticket fermé n'accepte plus de message.
 */
#[AsLiveComponent('Messagerie:SupportThread')]
final class SupportThread
{
    use DefaultActionTrait;

    #[LiveProp]
    public SupportTicket $ticket;

    #[LiveProp(writable: true)]
    public string $content = '';

    /**
     * @var list<string>
     */
    public array $errors = [];

    /**
     * @var list<SupportMessage>|null
     */
    private ?array $messages = null;

    public function __construct(
        private readonly Security $security,
        private readonly SupportMessageRepository $messageRepository,
        private readonly SupportTicketManager $supportTicketManager,
    ) {
    }

    #[PostMount]
    public function onMount(): void
    {
        $this->denyUnlessOwner();
        $this->markAsRead();
    }

    #[PostHydrate]
    public function onHydrate(): void
    {
        $this->denyUnlessOwner();
    }

    /**
     * Appelée par le polling : marque les nouvelles réponses comme lues.
     */
    #[LiveAction]
    public function refresh(): void
    {
        $this->markAsRead();
    }

    #[LiveAction]
    public function send(): void
    {
        $this->errors = $this->supportTicketManager->reply($this->ticket, $this->getAgence(), false, $this->content);

        if ([] === $this->errors) {
            $this->content = '';
        }

        $this->messages = null;
    }

    /**
     * @return list<SupportMessage>
     */
    public function getMessages(): array
    {
        return $this->messages ??= $this->messageRepository->findForTicket($this->ticket);
    }

    private function getAgence(): User
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        return $user;
    }

    private function markAsRead(): void
    {
        $this->messageRepository->markAsRead($this->ticket, false);
    }

    private function denyUnlessOwner(): void
    {
        $user = $this->security->getUser();

        if (!$user instanceof User || $user !== $this->ticket->getAgence()) {
            throw new AccessDeniedException('Ce ticket ne vous appartient pas.');
        }
    }
}
