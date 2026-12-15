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
 * Pages de la colonne « Découvrir » du footer.
 *
 * URLs : /{pays}-{langue}/discover/…, une page (un template Twig) par lien du footer.
 */
final class DiscoverController extends AbstractController
{
    /**
     * Toutes les villes.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/discover/all-cities/',
        name: 'app_discover_all_cities',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function allCities(): Response
    {
        return $this->render('public/footer_pages/discover/all_cities.html.twig');
    }

    /**
     * Toutes les régions.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/discover/all-regions/',
        name: 'app_discover_all_regions',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function allRegions(): Response
    {
        return $this->render('public/footer_pages/discover/all_regions.html.twig');
    }

    /**
     * Tous les pays.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/discover/all-countries/',
        name: 'app_discover_all_countries',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function allCountries(): Response
    {
        return $this->render('public/footer_pages/discover/all_countries.html.twig');
    }
}
