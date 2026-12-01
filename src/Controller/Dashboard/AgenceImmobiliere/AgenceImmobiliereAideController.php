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

use App\Entity\Faq;
use App\Repository\FaqRepository;
use App\Routing\PublicRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(
    path: PublicRoute::PREFIX.'/dashboard/pro/help',
    name: 'agence_immobiliere_',
    requirements: PublicRoute::REQUIREMENTS
)]
/**
 * HTTP controller for module Dashboard / AgenceImmobiliere / AgenceImmobiliereAideController.
 *
 * Centralizes actions exposed by the routes declared in this class.
 */
final class AgenceImmobiliereAideController extends AbstractController
{
    #[Route('', name: 'aide')]
    /**
     * Handles the index controller action.
     */
    public function index(FaqRepository $faqRepository): Response
    {
        return $this->render('dashboard/agence_immobiliere/agence_immobiliere_aide/index.html.twig', [
            'faqs' => $faqRepository->findByAudience(Faq::AUDIENCE_AGENCY),
        ]);
    }
}
