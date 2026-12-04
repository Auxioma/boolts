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
 * Pages de l’onglet « Vendre » de la navbar.
 *
 * URLs : /{pays}-{langue}/sell/…, une page (un template Twig) par entrée du sous-menu.
 */
final class SellController extends AbstractController
{
    /**
     * Diffuser une annonce.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/sell/post-listing/',
        name: 'app_sell_post_listing',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function postListing(): Response
    {
        return $this->render('public/navbar_pages/sell/post_listing.html.twig');
    }

    /**
     * Estimer mon bien.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/sell/valuation/',
        name: 'app_sell_valuation',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function valuation(): Response
    {
        return $this->render('public/navbar_pages/sell/valuation.html.twig');
    }

    /**
     * Trouver une agence.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/sell/agencies/',
        name: 'app_sell_agencies',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function agencies(): Response
    {
        return $this->render('public/navbar_pages/sell/agencies.html.twig');
    }

    /**
     * Conseils vendeurs.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/sell/advice/',
        name: 'app_sell_advice',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function advice(): Response
    {
        return $this->render('public/navbar_pages/sell/advice.html.twig');
    }
}
