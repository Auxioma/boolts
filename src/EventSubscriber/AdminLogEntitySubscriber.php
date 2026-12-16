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

namespace App\EventSubscriber;

use App\Entity\Enum\AdminLogAction;
use App\Entity\User;
use App\Service\AdminLog\AdminLogger;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\PersistentCollection;
use Doctrine\Persistence\Proxy;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Journalise chaque donnée créée, modifiée ou supprimée depuis le back-office,
 * avec les valeurs avant / après.
 *
 * Les écritures ont lieu pendant le flush, dans la transaction Doctrine : une
 * modification ne peut pas être enregistrée sans sa trace, ni l'inverse. Seules les
 * relations plusieurs-à-plusieurs sont tracées juste après la validation.
 */
#[AsDoctrineListener(Events::onFlush)]
#[AsDoctrineListener(Events::postPersist)]
#[AsDoctrineListener(Events::postUpdate)]
#[AsDoctrineListener(Events::postRemove)]
#[AsDoctrineListener(Events::postFlush)]
final class AdminLogEntitySubscriber implements ResetInterface
{
    /**
     * Suppressions en attente : Doctrine efface l'identifiant avant postRemove.
     *
     * @var array<int, array{id: string, label: string, changes: array<string, array{avant: mixed, apres: mixed}>}>
     */
    private array $deletions = [];

    /**
     * Relations plusieurs-à-plusieurs modifiées : elles n'ont pas d'événement Doctrine dédié.
     *
     * @var list<array{owner: object, field: string, removed: list<mixed>, added: list<mixed>}>
     */
    private array $collections = [];

    public function __construct(private readonly AdminLogger $adminLogger)
    {
    }

    public function reset(): void
    {
        $this->deletions = [];
        $this->collections = [];
    }

    public function onFlush(OnFlushEventArgs $event): void
    {
        $this->reset();

        if (null === $this->adminLogger->currentAdmin()) {
            return;
        }

        $entityManager = $event->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        foreach ($unitOfWork->getScheduledEntityDeletions() as $entity) {
            $changes = [];

            foreach ($unitOfWork->getOriginalEntityData($entity) as $field => $value) {
                if (!$value instanceof PersistentCollection) {
                    $changes[$field] = [
                        'avant' => $this->normalize($entityManager, $field, $value),
                        'apres' => null,
                    ];
                }
            }

            $this->deletions[spl_object_id($entity)] = [
                'id' => $this->identifier($entityManager, $entity),
                'label' => $this->label($entity),
                'changes' => $changes,
            ];
        }

        foreach ($unitOfWork->getScheduledCollectionUpdates() as $collection) {
            $mapping = $collection->getMapping();
            $owner = $collection->getOwner();

            if (null === $owner || !$mapping->isManyToMany() || !$mapping->isOwningSide()) {
                continue;
            }

            $normalize = fn (object $item): mixed => $this->normalize($entityManager, $mapping->fieldName, $item);

            $this->collections[] = [
                'owner' => $owner,
                'field' => $mapping->fieldName,
                'removed' => array_map($normalize, array_values($collection->getDeleteDiff())),
                'added' => array_map($normalize, array_values($collection->getInsertDiff())),
            ];
        }
    }

    public function postPersist(PostPersistEventArgs $event): void
    {
        $this->logChangeSet(AdminLogAction::CREATE, $event->getObjectManager(), $event->getObject());
    }

    public function postUpdate(PostUpdateEventArgs $event): void
    {
        $this->logChangeSet(AdminLogAction::UPDATE, $event->getObjectManager(), $event->getObject());
    }

    public function postRemove(PostRemoveEventArgs $event): void
    {
        $entity = $event->getObject();
        $deletion = $this->deletions[spl_object_id($entity)] ?? null;

        if (null !== $deletion) {
            $this->write(
                AdminLogAction::DELETE,
                $this->className($entity),
                $deletion['id'],
                $deletion['label'],
                $deletion['changes'],
            );
        }
    }

    public function postFlush(): void
    {
        $collections = $this->collections;
        $this->reset();

        foreach ($collections as $collection) {
            if ([] === $collection['removed'] && [] === $collection['added']) {
                continue;
            }

            $owner = $collection['owner'];

            $this->write(
                AdminLogAction::UPDATE,
                $this->className($owner),
                method_exists($owner, 'getId') ? (string) $owner->getId() : '',
                $this->label($owner),
                [$collection['field'] => [
                    'avant' => ['retirés' => $collection['removed']],
                    'apres' => ['ajoutés' => $collection['added']],
                ]],
            );
        }
    }

    private function logChangeSet(AdminLogAction $action, EntityManagerInterface $entityManager, object $entity): void
    {
        if (null === $this->adminLogger->currentAdmin()) {
            return;
        }

        $changes = [];

        foreach ($entityManager->getUnitOfWork()->getEntityChangeSet($entity) as $field => $change) {
            if ($change instanceof PersistentCollection) {
                continue;
            }

            [$before, $after] = $change;

            if ($before instanceof PersistentCollection || $after instanceof PersistentCollection) {
                continue;
            }

            $before = $this->normalize($entityManager, $field, $before);
            $after = $this->normalize($entityManager, $field, $after);

            // « 100 » devenu « 100.00 » au passage du formulaire n'est pas une modification.
            $sameNumber = is_numeric($before) && is_numeric($after) && (float) $before === (float) $after;

            // Un secret modifié reste signalé, même si les deux valeurs sont masquées.
            if (AdminLogger::MASK !== $after && ($before === $after || $sameNumber)) {
                continue;
            }

            $changes[$field] = ['avant' => $before, 'apres' => $after];
        }

        if ([] === $changes && AdminLogAction::UPDATE === $action) {
            return;
        }

        $this->write(
            $action,
            $this->className($entity),
            $this->identifier($entityManager, $entity),
            $this->label($entity),
            $changes,
        );
    }

    /**
     * @param array<string, array{avant: mixed, apres: mixed}> $changes
     */
    private function write(AdminLogAction $action, string $type, string $id, string $label, array $changes): void
    {
        $this->adminLogger->log(
            action: $action,
            description: \sprintf('%s : %s #%s%s', $action->label(), $type, $id, '' !== $label ? ' ('.$label.')' : ''),
            admin: $this->adminLogger->currentAdmin(),
            entityType: $type,
            entityId: $id,
            changes: $changes,
        );
    }

    private function normalize(EntityManagerInterface $entityManager, string $field, mixed $value): mixed
    {
        if (null === $value || '' === $value) {
            return $value;
        }

        if (1 === preg_match(AdminLogger::SENSITIVE_PATTERN, $field)) {
            return AdminLogger::MASK;
        }

        if (\is_array($value)) {
            $normalized = [];

            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalize($entityManager, \is_string($key) ? $key : $field, $item);
            }

            return $normalized;
        }

        if (\is_string($value)) {
            return mb_scrub($value, 'UTF-8');
        }

        if (!\is_object($value)) {
            return \is_resource($value) ? '[binaire]' : $value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($entityManager->getMetadataFactory()->isTransient($this->realClass($value))) {
            return $value instanceof \Stringable ? (string) $value : $this->className($value);
        }

        // Une relation non chargée est identifiée par son id, sans requête supplémentaire pendant le flush.
        $label = $entityManager->getUnitOfWork()->isUninitializedObject($value) ? '' : $this->label($value);

        return \sprintf(
            '%s #%s%s',
            $this->className($value),
            $this->identifier($entityManager, $value),
            '' !== $label ? ' ('.$label.')' : '',
        );
    }

    private function identifier(EntityManagerInterface $entityManager, object $entity): string
    {
        $unitOfWork = $entityManager->getUnitOfWork();

        return $unitOfWork->isInIdentityMap($entity)
            ? implode('-', array_map(strval(...), $unitOfWork->getEntityIdentifier($entity)))
            : '';
    }

    private function label(object $entity): string
    {
        if ($entity instanceof User) {
            return $entity->getEntreprise() ?? $entity->getEmail() ?? '';
        }

        foreach (['getReferenceInterne', 'getReference', 'getName', 'getNom', 'getLabel', 'getCode', 'getSlug'] as $getter) {
            if (!method_exists($entity, $getter)) {
                continue;
            }

            $label = $entity->{$getter}();

            if (\is_string($label) && '' !== $label) {
                return mb_substr($label, 0, 150);
            }
        }

        return '';
    }

    private function className(object $entity): string
    {
        return new \ReflectionClass($this->realClass($entity))->getShortName();
    }

    /**
     * @return class-string
     */
    private function realClass(object $entity): string
    {
        $parent = get_parent_class($entity);

        return $entity instanceof Proxy && false !== $parent ? $parent : $entity::class;
    }
}
