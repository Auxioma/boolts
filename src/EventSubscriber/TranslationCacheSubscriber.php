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

use App\Entity\Translation;
use App\Service\DatabaseTranslator;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Vide le cache des langues dont une traduction vient d'être créée, modifiée ou supprimée.
 */
#[AsDoctrineListener(Events::onFlush)]
#[AsDoctrineListener(Events::postFlush)]
final class TranslationCacheSubscriber
{
    /** @var array<string, true> */
    private array $locales = [];

    public function __construct(private readonly CacheInterface $cache)
    {
    }

    public function onFlush(OnFlushEventArgs $event): void
    {
        $this->locales = [];
        $unitOfWork = $event->getObjectManager()->getUnitOfWork();

        foreach ([
            $unitOfWork->getScheduledEntityInsertions(),
            $unitOfWork->getScheduledEntityUpdates(),
            $unitOfWork->getScheduledEntityDeletions(),
        ] as $entities) {
            foreach ($entities as $entity) {
                if (!$entity instanceof Translation) {
                    continue;
                }

                $this->locales[(string) $entity->getLocale()] = true;

                // Langue d'origine si la traduction a changé de langue.
                $previousLocale = $unitOfWork->getEntityChangeSet($entity)['locale'][0] ?? null;

                if (\is_string($previousLocale)) {
                    $this->locales[$previousLocale] = true;
                }
            }
        }
    }

    public function postFlush(): void
    {
        $locales = array_keys($this->locales);
        $this->locales = [];

        foreach ($locales as $locale) {
            $this->cache->delete(DatabaseTranslator::cacheKey((string) $locale));
        }
    }
}
