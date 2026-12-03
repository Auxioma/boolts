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

namespace App\Controller\Dashboard\Visiteur;

use App\Routing\PublicRoute;
use App\Service\Dashboard\VisiteurUnreadCounter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Compteurs des pastilles de la messagerie particulier, relus par le contrôleur Stimulus
 * « dashboard-unread » pour mettre les pastilles à jour sans recharger la page.
 */
#[IsGranted('ROLE_USER')]
final class VisiteurUnreadController extends AbstractController
{
    #[Route(
        path: PublicRoute::PREFIX.'/dashboard/user/non-lus',
        name: 'app_dashboard_visiteur_unread_counts',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET'],
    )]
    public function __invoke(VisiteurUnreadCounter $visiteurUnreadCounter): JsonResponse
    {
        $response = new JsonResponse($visiteurUnreadCounter->compute());
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
