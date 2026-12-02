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

namespace App\Repository\Support;

use App\Entity\Support\SupportMessage;
use App\Entity\Support\SupportTicket;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SupportMessage>
 */
class SupportMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SupportMessage::class);
    }

    /**
     * Messages d'un ticket, du plus ancien au plus récent.
     *
     * @return list<SupportMessage>
     */
    public function findForTicket(SupportTicket $ticket): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.ticket = :ticket')
            ->setParameter('ticket', $ticket)
            ->orderBy('m.createdAt', 'ASC')
            ->addOrderBy('m.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Marque comme lus les messages reçus : ceux de l'administration quand
     * l'agence lit ($readerIsAdmin = false), ceux de l'agence sinon.
     */
    public function markAsRead(SupportTicket $ticket, bool $readerIsAdmin): int
    {
        return $this->createQueryBuilder('m')
            ->update()
            ->set('m.readAt', ':now')
            ->andWhere('m.ticket = :ticket')
            ->andWhere('m.fromAdmin = :fromAdmin')
            ->andWhere('m.readAt IS NULL')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('ticket', $ticket)
            ->setParameter('fromAdmin', !$readerIsAdmin)
            ->getQuery()
            ->execute();
    }

    /**
     * Réponses de l'administration non lues par l'agence, indexées par id de ticket.
     *
     * @param list<SupportTicket> $tickets
     *
     * @return array<int, int>
     */
    public function countUnreadForAgenceByTicket(array $tickets): array
    {
        if ([] === $tickets) {
            return [];
        }

        $rows = $this->createQueryBuilder('m')
            ->select('IDENTITY(m.ticket) AS ticketId', 'COUNT(m.id) AS unread')
            ->andWhere('m.ticket IN (:tickets)')
            ->andWhere('m.fromAdmin = true')
            ->andWhere('m.readAt IS NULL')
            ->setParameter('tickets', $tickets)
            ->groupBy('m.ticket')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $counts[(int) $row['ticketId']] = (int) $row['unread'];
        }

        return $counts;
    }

    /**
     * Réponses de l'administration non lues par le demandeur, tous tickets confondus.
     */
    public function countUnreadForRequester(User $requester): int
    {
        return (int) $this->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->join('m.ticket', 't')
            ->andWhere('t.agence = :requester')
            ->andWhere('m.fromAdmin = true')
            ->andWhere('m.readAt IS NULL')
            ->setParameter('requester', $requester)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
