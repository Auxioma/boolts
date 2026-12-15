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
 * Pages de la colonne « Entreprise » du footer.
 *
 * URLs : /{pays}-{langue}/group/…, une page (un template Twig) par lien du footer.
 */
final class GroupController extends AbstractController
{
    /**
     * Qui sommes-nous ?
     */
    #[Route(
        path: PublicRoute::PREFIX.'/group/about-us/',
        name: 'app_group_about_us',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function aboutUs(): Response
    {
        return $this->render('public/footer_pages/group/about_us.html.twig');
    }

    /**
     * Recrutement.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/group/careers/',
        name: 'app_group_careers',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function careers(): Response
    {
        return $this->render('public/footer_pages/group/careers.html.twig');
    }

    /**
     * Espace presse.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/group/press/',
        name: 'app_group_press',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function press(): Response
    {
        return $this->render('public/footer_pages/group/press.html.twig');
    }
}
