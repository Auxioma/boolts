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

namespace App\Entity;

use App\Entity\Enum\AdminLogAction;
use App\Repository\AdminLogRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Journal des actions du back-office, en ajout seul.
 *
 * Les lignes sont écrites uniquement par App\Service\AdminLog\AdminLogger : aucun setter ici,
 * et des triggers MySQL refusent tout UPDATE ou DELETE (voir AdminLogProtection).
 * L'administrateur est recopié (id + e-mail) sans clé étrangère, pour que la trace
 * survive telle quelle à la suppression ou à la modification de son compte.
 */
#[ORM\Entity(repositoryClass: AdminLogRepository::class, readOnly: true)]
#[ORM\Table(name: 'admin_log')]
#[ORM\Index(name: 'idx_admin_log_created_at', columns: ['created_at'])]
#[ORM\Index(name: 'idx_admin_log_admin', columns: ['admin_email', 'created_at'])]
#[ORM\Index(name: 'idx_admin_log_entity', columns: ['entity_type', 'entity_id'])]
#[ORM\Index(name: 'idx_admin_log_request', columns: ['request_id'])]
class AdminLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::BIGINT)]
    private ?int $id = null;

    /**
     * @param string                                                $requestId identifiant commun aux lignes d'une même requête HTTP
     * @param array<string, array{avant: mixed, apres: mixed}>|null $changes
     */
    public function __construct(
        #[ORM\Column]
        private \DateTimeImmutable $createdAt,
        #[ORM\Column(length: 32)]
        private string $requestId,
        #[ORM\Column(length: 20, enumType: AdminLogAction::class)]
        private AdminLogAction $action,
        #[ORM\Column(length: 500)]
        private string $description,
        #[ORM\Column(nullable: true)]
        private ?int $adminId = null,
        #[ORM\Column(length: 250, nullable: true)]
        private ?string $adminEmail = null,
        #[ORM\Column(length: 45, nullable: true)]
        private ?string $ipAddress = null,
        #[ORM\Column(length: 512, nullable: true)]
        private ?string $userAgent = null,
        #[ORM\Column(length: 10, nullable: true)]
        private ?string $httpMethod = null,
        #[ORM\Column(type: Types::TEXT, nullable: true)]
        private ?string $url = null,
        #[ORM\Column(nullable: true)]
        private ?int $statusCode = null,
        #[ORM\Column(length: 100, nullable: true)]
        private ?string $entityType = null,
        #[ORM\Column(length: 64, nullable: true)]
        private ?string $entityId = null,
        #[ORM\Column(type: Types::JSON, nullable: true)]
        private ?array $changes = null,
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getRequestId(): string
    {
        return $this->requestId;
    }

    public function getAction(): AdminLogAction
    {
        return $this->action;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getAdminId(): ?int
    {
        return $this->adminId;
    }

    public function getAdminEmail(): ?string
    {
        return $this->adminEmail;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function getHttpMethod(): ?string
    {
        return $this->httpMethod;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getEntityType(): ?string
    {
        return $this->entityType;
    }

    public function getEntityId(): ?string
    {
        return $this->entityId;
    }

    /**
     * @return array<string, array{avant: mixed, apres: mixed}>|null
     */
    public function getChanges(): ?array
    {
        return $this->changes;
    }
}
