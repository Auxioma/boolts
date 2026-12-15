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

namespace App\Service\Support;

use App\Entity\Support\SupportMessage;
use App\Entity\Support\SupportTicket;
use App\Entity\User;
use App\Service\Messagerie\MessagerieManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Ouverture, réponses et fermeture des tickets « Service client ».
 */
final class SupportTicketManager
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Ouvre un nouveau ticket avec le premier message de l'agence.
     *
     * @return array{0: SupportTicket|null, 1: list<string>} ticket créé (null en cas d'erreur) et erreurs
     */
    public function open(User $agence, string $content): array
    {
        $errors = $this->validate($content);

        if ([] !== $errors) {
            return [null, $errors];
        }

        $ticket = (new SupportTicket())->setAgence($agence);
        $this->entityManager->persist($ticket);

        $this->addMessage($ticket, $agence, false, $content);

        return [$ticket, []];
    }

    /**
     * Ajoute un message à un ticket ouvert.
     *
     * @return list<string> erreurs de validation (vide si le message est envoyé)
     */
    public function reply(SupportTicket $ticket, User $sender, bool $fromAdmin, string $content): array
    {
        if ($ticket->isClosed()) {
            return [$this->translator->trans('messaging.support.closed_notice')];
        }

        if (!$fromAdmin && $sender !== $ticket->getAgence()) {
            throw new \LogicException('Seule l’agence du ticket peut y répondre.');
        }

        $errors = $this->validate($content);

        if ([] !== $errors) {
            return $errors;
        }

        $this->addMessage($ticket, $sender, $fromAdmin, $content);

        return [];
    }

    public function close(SupportTicket $ticket): void
    {
        $ticket->close();
        $this->entityManager->flush();
    }

    public function reopen(SupportTicket $ticket): void
    {
        $ticket->reopen();
        $this->entityManager->flush();
    }

    /**
     * @return list<string>
     */
    private function validate(string $content): array
    {
        $content = mb_trim($content);

        if ('' === $content) {
            return [$this->translator->trans('messaging.error.empty')];
        }

        if (mb_strlen($content) > MessagerieManager::MAX_CONTENT_LENGTH) {
            return [$this->translator->trans('messaging.error.too_long', ['%max%' => MessagerieManager::MAX_CONTENT_LENGTH])];
        }

        return [];
    }

    private function addMessage(SupportTicket $ticket, User $sender, bool $fromAdmin, string $content): void
    {
        $content = mb_trim($content);

        $message = (new SupportMessage())
            ->setTicket($ticket)
            ->setSender($sender)
            ->setFromAdmin($fromAdmin)
            ->setContent($content);

        $ticket
            ->setLastMessageAt(new \DateTimeImmutable())
            ->setLastMessagePreview(mb_substr($content, 0, 255));

        $this->entityManager->persist($message);
        $this->entityManager->flush();
    }
}
