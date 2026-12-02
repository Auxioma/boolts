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

namespace App\Entity\Support;

use App\Entity\Enum\SupportTicketStatus;
use App\Entity\Traits\CreatedAtTraits;
use App\Entity\User;
use App\Repository\Support\SupportTicketRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Ticket « Service client » : discussion entre une agence ou un particulier et
 * l'administration (back-office EasyAdmin). L'administrateur peut fermer le
 * ticket : le demandeur ne peut alors plus y répondre et ouvre une nouvelle
 * discussion si besoin.
 *
 * `agence` désigne le demandeur (agence ou particulier) ; le nom de la colonne
 * est conservé pour ne pas migrer les données existantes.
 */
#[ORM\Entity(repositoryClass: SupportTicketRepository::class)]
#[ORM\Table(name: 'support_ticket')]
#[ORM\Index(name: 'IDX_SUPPORT_TICKET_AGENCE_LAST', columns: ['agence_id', 'last_message_at'])]
#[ORM\HasLifecycleCallbacks]
class SupportTicket
{
    use CreatedAtTraits;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $agence = null;

    #[ORM\Column(length: 20, enumType: SupportTicketStatus::class)]
    private SupportTicketStatus $status = SupportTicketStatus::OPEN;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $closedAt = null;

    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $lastMessageAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $lastMessagePreview = null;

    /**
     * @var Collection<int, SupportMessage>
     */
    #[ORM\OneToMany(targetEntity: SupportMessage::class, mappedBy: 'ticket', orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC', 'id' => 'ASC'])]
    private Collection $messages;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
    }

    public function __toString(): string
    {
        return 'Ticket #'.$this->id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgence(): ?User
    {
        return $this->agence;
    }

    public function setAgence(?User $agence): static
    {
        $this->agence = $agence;

        return $this;
    }

    public function getStatus(): SupportTicketStatus
    {
        return $this->status;
    }

    public function isClosed(): bool
    {
        return SupportTicketStatus::CLOSED === $this->status;
    }

    public function close(): static
    {
        $this->status = SupportTicketStatus::CLOSED;
        $this->closedAt = new \DateTimeImmutable();

        return $this;
    }

    public function reopen(): static
    {
        $this->status = SupportTicketStatus::OPEN;
        $this->closedAt = null;

        return $this;
    }

    public function getClosedAt(): ?\DateTimeImmutable
    {
        return $this->closedAt;
    }

    public function getLastMessageAt(): ?\DateTimeImmutable
    {
        return $this->lastMessageAt;
    }

    public function setLastMessageAt(?\DateTimeImmutable $lastMessageAt): static
    {
        $this->lastMessageAt = $lastMessageAt;

        return $this;
    }

    public function getLastMessagePreview(): ?string
    {
        return $this->lastMessagePreview;
    }

    public function setLastMessagePreview(?string $lastMessagePreview): static
    {
        $this->lastMessagePreview = $lastMessagePreview;

        return $this;
    }

    /**
     * @return Collection<int, SupportMessage>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    /**
     * Messages de l'agence pas encore lus par l'administration.
     */
    public function getUnreadForAdminCount(): int
    {
        return $this->messages->filter(
            static fn (SupportMessage $message): bool => !$message->isFromAdmin() && null === $message->getReadAt(),
        )->count();
    }
}
