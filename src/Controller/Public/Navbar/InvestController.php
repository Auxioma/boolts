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

namespace App\Controller\Public\Navbar;

use App\Routing\PublicRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages de l’onglet « Investir » de la navbar.
 *
 * URLs : /{pays}-{langue}/invest/…, une page (un template Twig) par entrée du sous-menu.
 */
final class InvestController extends AbstractController
{
    /**
     * Opportunités d’investissement.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/invest/opportunities/',
        name: 'app_invest_opportunities',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function opportunities(): Response
    {
        return $this->render('public/navbar_pages/invest/opportunities.html.twig');
    }

    /**
     * Biens d’investissement.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/invest/properties/',
        name: 'app_invest_properties',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function properties(): Response
    {
        return $this->render('public/navbar_pages/invest/properties.html.twig');
    }

    /**
     * Investissement locatif.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/invest/rental-investment/',
        name: 'app_invest_rental_investment',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function rentalInvestment(): Response
    {
        return $this->render('public/navbar_pages/invest/rental_investment.html.twig');
    }

    /**
     * Investir à l’étranger.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/invest/abroad/',
        name: 'app_invest_abroad',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function abroad(): Response
    {
        return $this->render('public/navbar_pages/invest/abroad.html.twig');
    }

    /**
     * Guides par pays.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/invest/country-guides/',
        name: 'app_invest_country_guides',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function countryGuides(): Response
    {
        return $this->render('public/navbar_pages/invest/country_guides.html.twig');
    }
}
