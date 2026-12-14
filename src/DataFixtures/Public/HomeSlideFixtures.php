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

namespace App\DataFixtures\Public;

use App\Service\HomeSlider\HomeSlideInstaller;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Cartes France et Maroc du slider de l'accueil (contenu : App\Data\HomeSlideCatalog).
 */
final class HomeSlideFixtures extends Fixture
{
    public function __construct(private readonly HomeSlideInstaller $installer)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->installer->install();
    }
}
