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

use App\Service\AdminLog\AdminLogProtection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * À lancer quand la base est créée par doctrine:schema:update, qui ne gère pas les triggers.
 * Inutile après doctrine:migrations:migrate : la migration les installe déjà.
 */
#[AsCommand(
    name: 'app:admin-log:protect',
    description: 'Installe les triggers qui interdisent de modifier ou d’effacer le journal d’administration.',
)]
final class ProtectAdminLogCommand
{
    public function __construct(private readonly AdminLogProtection $protection)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $io->success(\sprintf('Journal protégé (%d trigger(s) créé(s)).', $this->protection->install()));

        return Command::SUCCESS;
    }
}
