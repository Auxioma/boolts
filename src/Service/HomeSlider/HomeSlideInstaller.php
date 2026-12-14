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

namespace App\Service\HomeSlider;

use App\Data\HomeSlideCatalog;
use App\Entity\HomeSlide;
use App\Repository\HomeSlideRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crée les cartes d'origine du slider de l'accueil.
 *
 * Un pays qui a déjà des cartes n'est jamais modifié : le travail fait dans le
 * back-office est conservé.
 */
final readonly class HomeSlideInstaller
{
    public function __construct(
        private HomeSlideRepository $homeSlideRepository,
        private EntityManagerInterface $entityManager,
        private SlideContentNormalizer $normalizer,
    ) {
    }

    /**
     * @return int nombre de cartes créées
     */
    public function install(): int
    {
        $positions = [];
        $installed = [];
        $created = 0;

        foreach (HomeSlideCatalog::all() as $data) {
            $country = $data['country'];
            $installed[$country] ??= $this->homeSlideRepository->count(['country' => $country]) > 0;

            if ($installed[$country]) {
                continue;
            }

            $key = $country.$data['row'];
            $positions[$key] = ($positions[$key] ?? 0) + 1;
            $this->entityManager->persist((new HomeSlide())
                ->setCountry($country)
                ->setRow($data['row'])
                ->setPosition($positions[$key])
                ->setName($data['name'])
                ->setLinkPage($data['linkPage'])
                ->setContent($this->normalizer->normalize($data['content'])));
            ++$created;
        }

        $this->entityManager->flush();

        return $created;
    }
}
