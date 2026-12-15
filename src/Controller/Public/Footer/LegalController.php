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

namespace App\Controller\Public\Footer;

use App\Routing\PublicRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages légales liées depuis la ligne de copyright du footer.
 *
 * URLs : /{pays}-{langue}/legal/…, une page (un template Twig) par lien.
 */
final class LegalController extends AbstractController
{
    /**
     * Confidentialité.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/legal/privacy/',
        name: 'app_legal_privacy',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function privacy(): Response
    {
        return $this->render('public/footer_pages/legal/privacy.html.twig');
    }

    /**
     * Conditions générales.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/legal/terms/',
        name: 'app_legal_terms',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function terms(): Response
    {
        return $this->render('public/footer_pages/legal/terms.html.twig');
    }

    /**
     * Fonctionnement du site.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/legal/how-it-works/',
        name: 'app_legal_how_it_works',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function howItWorks(): Response
    {
        return $this->render('public/footer_pages/legal/how_it_works.html.twig');
    }
}
