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

use App\Entity\Enum\AdminLogAction;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Types\Types;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Seul point d'écriture du journal d'administration.
 *
 * L'insertion passe par DBAL (et non par l'EntityManager) : elle peut ainsi se faire
 * pendant un flush, dans la même transaction que la modification journalisée.
 */
final class AdminLogger
{
    public const string SENSITIVE_PATTERN = '/password|passwd|token|secret|authcode/i';
    public const string MASK = '[masqué]';

    private const string REQUEST_ID_ATTRIBUTE = '_admin_log_request_id';

    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * Administrateur à l'origine de la requête en cours, ou null hors du back-office
     * (site public, commandes, webhooks…).
     */
    public function currentAdmin(): ?User
    {
        $request = $this->requestStack->getMainRequest();

        if (null === $request || !self::isAdminPath($request)) {
            return null;
        }

        $user = $this->security->getUser();

        return $user instanceof User && self::isAdmin($user) ? $user : null;
    }

    public static function isAdminPath(Request $request): bool
    {
        $path = $request->getPathInfo();

        return '/admin' === $path || str_starts_with($path, '/admin/');
    }

    public static function isAdmin(User $user): bool
    {
        return \in_array('ROLE_ADMIN', $user->getRoles(), true);
    }

    /**
     * Écrit une ligne ; toute erreur remonte à l'appelant.
     *
     * @param array<string, array{avant: mixed, apres: mixed}>|null $changes
     */
    public function log(
        AdminLogAction $action,
        string $description,
        ?User $admin = null,
        ?string $adminEmail = null,
        ?int $statusCode = null,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $changes = null,
    ): void {
        $request = $this->requestStack->getMainRequest();

        $this->connection->insert('admin_log', [
            'created_at' => new \DateTimeImmutable(),
            'request_id' => $this->requestId($request),
            'action' => $action->value,
            'description' => self::cut($description, 500),
            'admin_id' => $admin?->getId(),
            'admin_email' => self::cut($admin?->getEmail() ?? $adminEmail, 250),
            'ip_address' => $request?->getClientIp(),
            'user_agent' => self::cut($request?->headers->get('User-Agent'), 512),
            'http_method' => self::cut($request?->getMethod(), 10),
            'url' => null !== $request ? self::cut(self::safeUrl($request), 8000) : null,
            'status_code' => $statusCode,
            'entity_type' => self::cut($entityType, 100),
            'entity_id' => self::cut($entityId, 64),
            'changes' => $changes,
        ], [
            'created_at' => Types::DATETIME_IMMUTABLE,
            'changes' => Types::JSON,
        ]);
    }

    /**
     * Variante pour les traces hors transaction métier (consultation, connexion…) :
     * une panne du journal est signalée dans les logs sans bloquer la page.
     */
    public function tryLog(
        AdminLogAction $action,
        string $description,
        ?User $admin = null,
        ?string $adminEmail = null,
        ?int $statusCode = null,
        ?string $entityType = null,
        ?string $entityId = null,
    ): void {
        try {
            $this->log($action, $description, $admin, $adminEmail, $statusCode, $entityType, $entityId);
        } catch (\Throwable $exception) {
            $this->logger->critical('Écriture impossible dans le journal d’administration.', [
                'exception' => $exception,
                'action' => $action->value,
                'description' => $description,
            ]);
        }
    }

    private function requestId(?Request $request): string
    {
        $requestId = $request?->attributes->get(self::REQUEST_ID_ATTRIBUTE);

        if (!\is_string($requestId)) {
            $requestId = bin2hex(random_bytes(16));
            $request?->attributes->set(self::REQUEST_ID_ATTRIBUTE, $requestId);
        }

        return $requestId;
    }

    /**
     * URL demandée, sans la valeur des éventuels jetons passés en paramètre.
     */
    private static function safeUrl(Request $request): string
    {
        $query = $request->query->all();

        array_walk_recursive($query, static function (mixed &$value, int|string $key): void {
            if (1 === preg_match(self::SENSITIVE_PATTERN, (string) $key)) {
                $value = self::MASK;
            }
        });

        $url = $request->getSchemeAndHttpHost().$request->getBaseUrl().$request->getPathInfo();

        return [] === $query ? $url : $url.'?'.urldecode(http_build_query($query));
    }

    private static function cut(?string $value, int $length): ?string
    {
        return null === $value ? null : mb_substr(mb_scrub($value, 'UTF-8'), 0, $length, 'UTF-8');
    }
}
