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

use App\Entity\Billing\AgencySubscription;
use App\Entity\Billing\Enum\PaymentStatus;
use App\Entity\Billing\Enum\PaymentType;
use App\Entity\Billing\Enum\SubscriptionStatus;
use App\Entity\Billing\Payment;
use App\Entity\Document\UserDocumentRequest;
use App\Entity\Enum\DocumentRequestStatus;
use App\Entity\Enum\StatutAnnonceImmobiliere;
use App\Entity\Enum\SupportTicketStatus;
use App\Entity\Property;
use App\Entity\Support\SupportTicket;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;

/**
 * Chiffres de la page d'accueil du back-office.
 */
final readonly class AdminDashboardStats
{
    private const string NEW_USERS_PERIOD = '-30 days';

    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    public function countPendingProperties(): int
    {
        return $this->entityManager->getRepository(Property::class)
            ->count(['statut' => StatutAnnonceImmobiliere::PENDING]);
    }

    public function countPublishedProperties(): int
    {
        return $this->entityManager->getRepository(Property::class)
            ->count(['statut' => StatutAnnonceImmobiliere::PUBLIEE]);
    }

    /**
     * Compte les demandes et non les envois : une agence peut renvoyer un fichier
     * avant la vérification, l'envoi précédent reste alors « en attente ».
     */
    public function countDocumentsUnderReview(): int
    {
        return $this->entityManager->getRepository(UserDocumentRequest::class)
            ->count(['status' => DocumentRequestStatus::UNDER_REVIEW]);
    }

    public function countOpenTickets(): int
    {
        return $this->entityManager->getRepository(SupportTicket::class)
            ->count(['status' => SupportTicketStatus::OPEN]);
    }

    public function countSubscriptionsInPaymentFailure(): int
    {
        return $this->entityManager->getRepository(AgencySubscription::class)
            ->count(['status' => self::recoverableFailureStatuses()]);
    }

    /**
     * @return list<SubscriptionStatus>
     */
    public static function recoverableFailureStatuses(): array
    {
        return array_values(array_filter(
            SubscriptionStatus::cases(),
            static fn (SubscriptionStatus $status): bool => $status->isRecoverableFailure(),
        ));
    }

    /**
     * @return array{total: int, recent: int}
     */
    public function countAgencies(): array
    {
        return $this->countUsers(
            $this->userQueryBuilder()
                ->andWhere('user.roles LIKE :agencyRole')
                ->setParameter('agencyRole', '%"ROLE_AGENCE"%'),
        );
    }

    /**
     * Un visiteur peut n'avoir aucun rôle enregistré : on exclut donc les autres profils.
     *
     * @return array{total: int, recent: int}
     */
    public function countVisitors(): array
    {
        return $this->countUsers(
            $this->userQueryBuilder()
                ->andWhere('user.roles NOT LIKE :agencyRole')
                ->andWhere('user.roles NOT LIKE :adminRole')
                ->setParameter('agencyRole', '%"ROLE_AGENCE"%')
                ->setParameter('adminRole', '%"ROLE_ADMIN"%'),
        );
    }

    /**
     * Abonnements payants en cours, par nom de forfait (mensuel et annuel regroupés).
     *
     * @return array<string, int>
     */
    public function countActivePaidSubscriptionsByPlan(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select('plan.code AS code', 'translation.name AS name', 'COUNT(subscription.id) AS total')
            ->from(AgencySubscription::class, 'subscription')
            ->innerJoin('subscription.plan', 'plan')
            ->leftJoin('plan.translations', 'translation', 'WITH', 'translation.locale = :locale')
            ->where('subscription.status IN (:statuses)')
            ->andWhere('plan.isFree = false')
            ->setParameter('locale', 'fr')
            ->setParameter('statuses', array_values(array_filter(
                SubscriptionStatus::cases(),
                static fn (SubscriptionStatus $status): bool => $status->isPaidAccessAllowed(),
            )))
            ->groupBy('plan.id', 'plan.code', 'plan.position', 'translation.name')
            ->orderBy('plan.position', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $totals = [];

        foreach ($rows as $row) {
            $name = (string) ($row['name'] ?? $row['code']);
            $totals[$name] = ($totals[$name] ?? 0) + (int) $row['total'];
        }

        return $totals;
    }

    /**
     * Paiements encaissés depuis le 1er du mois, remboursements déduits.
     * Les devises ne sont jamais additionnées entre elles.
     *
     * @return list<array{code: string, subscriptions: int, boosts: int, total: int}>
     */
    public function currentMonthRevenueByCurrency(): array
    {
        $rows = $this->entityManager->createQueryBuilder()
            ->select(
                'currency.code AS code',
                'SUM(payment.amountPaidMinor - payment.amountRefundedMinor) AS total',
                'SUM(CASE WHEN payment.type = :boostType THEN payment.amountPaidMinor - payment.amountRefundedMinor ELSE 0 END) AS boosts',
            )
            ->from(Payment::class, 'payment')
            ->innerJoin('payment.currency', 'currency')
            ->where('payment.status IN (:statuses)')
            ->andWhere('payment.paidAt >= :monthStart')
            ->setParameter('boostType', PaymentType::BOOSTER_PACK)
            ->setParameter('statuses', [
                PaymentStatus::SUCCEEDED,
                PaymentStatus::PARTIALLY_REFUNDED,
                PaymentStatus::REFUNDED,
            ])
            ->setParameter('monthStart', new \DateTimeImmutable('first day of this month midnight'))
            ->groupBy('currency.id', 'currency.code')
            ->orderBy('currency.code', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(
            static fn (array $row): array => [
                'code' => (string) $row['code'],
                'subscriptions' => (int) $row['total'] - (int) $row['boosts'],
                'boosts' => (int) $row['boosts'],
                'total' => (int) $row['total'],
            ],
            $rows,
        );
    }

    private function userQueryBuilder(): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()
            ->from(User::class, 'user')
            ->where('user.deletedAt IS NULL');
    }

    /**
     * @return array{total: int, recent: int}
     */
    private function countUsers(QueryBuilder $queryBuilder): array
    {
        $row = $queryBuilder
            ->select(
                'COUNT(user.id) AS total',
                'SUM(CASE WHEN user.createdAt >= :since THEN 1 ELSE 0 END) AS recent',
            )
            ->setParameter('since', new \DateTimeImmutable(self::NEW_USERS_PERIOD))
            ->getQuery()
            ->getSingleResult();

        return ['total' => (int) $row['total'], 'recent' => (int) $row['recent']];
    }
}
