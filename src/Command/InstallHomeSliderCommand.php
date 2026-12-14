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

namespace App\Command;

use App\Service\HomeSlider\HomeSlideInstaller;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Installe les cartes d'origine du slider de l'accueil (à lancer une fois en production,
 * où les fixtures ne sont pas disponibles).
 */
#[AsCommand(
    name: 'app:home-slider:install',
    description: 'Crée les cartes France et Maroc du slider de l’accueil (sans toucher aux pays déjà remplis).',
)]
final class InstallHomeSliderCommand
{
    public function __construct(private readonly HomeSlideInstaller $installer)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('%d carte(s) créée(s).', $this->installer->install()));

        return Command::SUCCESS;
    }
}
