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
 * Pages de la colonne « Boolts dans le monde » du footer.
 *
 * URLs : /{pays}-{langue}/global/…, une page (un template Twig) par lien du footer.
 */
final class WorldController extends AbstractController
{
    /**
     * Pays couverts.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/global/countries-covered/',
        name: 'app_global_countries_covered',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function countriesCovered(): Response
    {
        return $this->render('public/footer_pages/global/countries_covered.html.twig');
    }

    /**
     * Notre expansion.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/global/our-expansion/',
        name: 'app_global_our_expansion',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function ourExpansion(): Response
    {
        return $this->render('public/footer_pages/global/our_expansion.html.twig');
    }

    /**
     * Devenez pionnier dans votre pays.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/global/become-a-pioneer/',
        name: 'app_global_become_a_pioneer',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function becomeAPioneer(): Response
    {
        return $this->render('public/footer_pages/global/become_a_pioneer.html.twig');
    }

    /**
     * Devenir partenaire.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/global/become-a-partner/',
        name: 'app_global_become_a_partner',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function becomeAPartner(): Response
    {
        return $this->render('public/footer_pages/global/become_a_partner.html.twig');
    }
}
