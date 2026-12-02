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

namespace App\Twig;

use App\Service\Dashboard\ProUnreadCounter;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * {{ pro_unread_counts() }} → compteurs des pastilles du dashboard pro
 * (annonce, contact, support, messagerie, notifications).
 */
final class ProUnreadExtension extends AbstractExtension
{
    public function __construct(
        private readonly ProUnreadCounter $proUnreadCounter,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('pro_unread_counts', $this->proUnreadCounter->getCounts(...)),
        ];
    }
}
