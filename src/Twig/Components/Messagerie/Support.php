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

use App\Entity\Support\SupportTicket;
use App\Entity\User;
use App\Repository\Support\SupportMessageRepository;
use App\Repository\Support\SupportTicketRepository;
use App\Security\Voter\AgencyDocumentVoter;
use App\Service\Support\SupportTicketManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Messagerie agence ou particulier, onglet « Service client » : tickets de
 * l'utilisateur avec l'administration + fil sélectionné, ou rédaction d'une
 * nouvelle discussion.
 */
#[AsLiveComponent('Messagerie:Support')]
final class Support
{
    use DefaultActionTrait;

    #[LiveProp(writable: true)]
    public ?int $ticket = null;

    /** Rédaction d'une nouvelle discussion (bouton « Contacter le service client »). */
    #[LiveProp(writable: true)]
    public bool $newTicket = false;

    /** Premier message de la nouvelle discussion. */
    #[LiveProp(writable: true)]
    public string $content = '';

    /**
     * @var list<string>
     */
    public array $errors = [];

    /**
     * @var list<SupportTicket>|null
     */
    private ?array $tickets = null;

    /**
     * @var array<int, int>|null
     */
    private ?array $unreadByTicket = null;

    public function __construct(
        private readonly Security $security,
        private readonly SupportTicketRepository $ticketRepository,
        private readonly SupportMessageRepository $messageRepository,
        private readonly SupportTicketManager $supportTicketManager,
    ) {
    }

    #[LiveAction]
    public function openTicket(#[LiveArg] int $id): void
    {
        $this->ticket = $id;
        $this->newTicket = false;
        $this->errors = [];
    }

    #[LiveAction]
    public function startNewTicket(): void
    {
        $this->newTicket = true;
        $this->errors = [];
    }

    #[LiveAction]
    public function create(): void
    {
        [$ticket, $this->errors] = $this->supportTicketManager->open($this->getOwner(), $this->content);

        if (null === $ticket) {
            return;
        }

        $this->ticket = $ticket->getId();
        $this->newTicket = false;
        $this->content = '';
        $this->tickets = null;
        $this->unreadByTicket = null;
    }

    /**
     * @return list<SupportTicket>
     */
    public function getTickets(): array
    {
        return $this->tickets ??= $this->ticketRepository->findForAgence($this->getOwner());
    }

    /**
     * @return array<int, int>
     */
    public function getUnreadByTicket(): array
    {
        return $this->unreadByTicket ??= $this->messageRepository->countUnreadForAgenceByTicket($this->getTickets());
    }

    /**
     * Ticket ouvert : celui demandé, sinon le plus récent.
     * Null en mode « nouvelle discussion » ou si l'agence n'a aucun ticket.
     */
    public function getSelectedTicket(): ?SupportTicket
    {
        if ($this->newTicket) {
            return null;
        }

        $tickets = $this->getTickets();

        foreach ($tickets as $ticket) {
            if ($ticket->getId() === $this->ticket) {
                return $ticket;
            }
        }

        return $tickets[0] ?? null;
    }

    /**
     * Auteur des tickets : particulier connecté, ou agence dont les documents sont validés.
     */
    private function getOwner(): User
    {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        if (
            $this->security->isGranted('ROLE_AGENCE')
            && !$this->security->isGranted(AgencyDocumentVoter::ACCESS_RESTRICTED_DASHBOARD)
        ) {
            throw new AccessDeniedException();
        }

        return $user;
    }
}
