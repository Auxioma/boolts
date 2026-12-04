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
 * Pages de l’onglet « Acheter » de la navbar.
 *
 * URLs : /{pays}-{langue}/buy/…, une page (un template Twig) par entrée du sous-menu.
 */
final class BuyController extends AbstractController
{
    /**
     * Immobilier neuf.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/buy/new-developments/',
        name: 'app_buy_new_developments',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function newDevelopments(): Response
    {
        return $this->render('public/navbar_pages/buy/new_developments.html.twig');
    }
}
