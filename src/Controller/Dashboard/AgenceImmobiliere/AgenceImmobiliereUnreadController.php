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

namespace App\Controller\Dashboard\AgenceImmobiliere;

use App\Routing\PublicRoute;
use App\Service\Dashboard\ProUnreadCounter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Compteurs des pastilles du dashboard pro, relus par le contrôleur Stimulus
 * « dashboard-unread » pour mettre les pastilles à jour sans recharger la page.
 */
#[IsGranted('ROLE_AGENCE')]
final class AgenceImmobiliereUnreadController extends AbstractController
{
    #[Route(
        path: PublicRoute::PREFIX.'/dashboard/pro/non-lus',
        name: 'agence_immobiliere_unread_counts',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET'],
    )]
    public function __invoke(ProUnreadCounter $proUnreadCounter): JsonResponse
    {
        $response = new JsonResponse($proUnreadCounter->compute());
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
