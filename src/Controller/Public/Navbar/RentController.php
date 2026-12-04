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
 * Pages de l’onglet « Louer » de la navbar.
 *
 * URLs : /{pays}-{langue}/rent/…, une page (un template Twig) par entrée du sous-menu.
 */
final class RentController extends AbstractController
{
    /**
     * Locations longue durée.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/rent/long-term-rentals/',
        name: 'app_rent_long_term_rentals',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function longTermRentals(): Response
    {
        return $this->render('public/navbar_pages/rent/long_term_rentals.html.twig');
    }
}
