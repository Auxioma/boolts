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
 * Pages de la colonne « Assistance » du footer.
 *
 * URLs : /{pays}-{langue}/support/…, une page (un template Twig) par lien du footer.
 */
final class SupportController extends AbstractController
{
    /**
     * Centre d’aide.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/support/help-center/',
        name: 'app_support_help_center',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function helpCenter(): Response
    {
        return $this->render('public/footer_pages/support/help_center.html.twig');
    }

    /**
     * Nous contacter.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/support/contact-us/',
        name: 'app_support_contact_us',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function contactUs(): Response
    {
        return $this->render('public/footer_pages/support/contact_us.html.twig');
    }

    /**
     * Sécurité et confiance.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/support/safety-and-trust/',
        name: 'app_support_safety_and_trust',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function safetyAndTrust(): Response
    {
        return $this->render('public/footer_pages/support/safety_and_trust.html.twig');
    }

    /**
     * Signaler un problème.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/support/report-a-problem/',
        name: 'app_support_report_a_problem',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function reportAProblem(): Response
    {
        return $this->render('public/footer_pages/support/report_a_problem.html.twig');
    }

    /**
     * Conseils anti-fraude.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/support/anti-fraud-tips/',
        name: 'app_support_anti_fraud_tips',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function antiFraudTips(): Response
    {
        return $this->render('public/footer_pages/support/anti_fraud_tips.html.twig');
    }
}
