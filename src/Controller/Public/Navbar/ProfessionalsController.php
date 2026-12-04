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
 * Pages de l’onglet « Trouver un pro » de la navbar.
 *
 * URLs : /{pays}-{langue}/professionals/…, une page (un template Twig) par entrée du sous-menu.
 */
final class ProfessionalsController extends AbstractController
{
    /**
     * Tous les professionnels.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/professionals/',
        name: 'app_professionals',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function index(): Response
    {
        return $this->render('public/navbar_pages/professionals/index.html.twig');
    }

    /**
     * Agences immobilières.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/professionals/agencies/',
        name: 'app_professionals_agencies',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function agencies(): Response
    {
        return $this->render('public/navbar_pages/professionals/agencies.html.twig');
    }

    /**
     * Agents immo indépendants.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/professionals/independent-agents/',
        name: 'app_professionals_independent_agents',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function independentAgents(): Response
    {
        return $this->render('public/navbar_pages/professionals/independent_agents.html.twig');
    }

    /**
     * Promoteurs.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/professionals/developers/',
        name: 'app_professionals_developers',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function developers(): Response
    {
        return $this->render('public/navbar_pages/professionals/developers.html.twig');
    }

    /**
     * Gestion locative.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/professionals/property-managers/',
        name: 'app_professionals_property_managers',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function propertyManagers(): Response
    {
        return $this->render('public/navbar_pages/professionals/property_managers.html.twig');
    }

    /**
     * Courtiers.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/professionals/brokers/',
        name: 'app_professionals_brokers',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function brokers(): Response
    {
        return $this->render('public/navbar_pages/professionals/brokers.html.twig');
    }
}
