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

namespace App\Controller\Public\Journal;

use App\Routing\PublicRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages Discover du journal, ouvertes depuis le slider « Achetez. Louez. Partout. » de l’accueil.
 *
 * URLs : /{pays}-{langue}/journal/discover/…, une page (un template Twig) par carte du slider.
 * Réservées à la France et au Maroc : 404 pour les autres pays.
 */
final class DiscoverController extends AbstractController
{
    /** @var list<string> pays (segment d’URL) dans lesquels ces pages existent */
    public const array COUNTRIES = ['fr', 'ma'];

    /** @var array<string, array<string, string>> pages liées à une ville : la ville de chaque pays */
    public const array CITIES = [
        'living_in' => ['fr' => 'bordeaux', 'ma' => 'casablanca'],
        'agency_spotlight' => ['fr' => 'marseille', 'ma' => 'marrakech'],
    ];

    private const string PATH = PublicRoute::PREFIX.'/journal/discover';

    private const array REQUIREMENTS = ['_country' => 'fr|ma'] + PublicRoute::REQUIREMENTS;

    /**
     * Nos coups de cœur du moment.
     */
    #[Route(
        path: self::PATH.'/editors-picks/',
        name: 'app_journal_discover_editors_picks',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function editorsPicks(string $_country): Response
    {
        return $this->renderPage('editors_picks', $_country);
    }

    /**
     * Vivre à Bordeaux (France) ou à Casablanca (Maroc).
     */
    #[Route(
        path: self::PATH.'/living-in/{city}/',
        name: 'app_journal_discover_living_in',
        requirements: [...self::REQUIREMENTS, 'city' => 'bordeaux|casablanca'],
        methods: ['GET']
    )]
    public function livingIn(string $_country, string $city): Response
    {
        return $this->renderCityPage('living_in', $_country, $city);
    }

    /**
     * Des biens à rénover.
     */
    #[Route(
        path: self::PATH.'/properties-to-renovate/',
        name: 'app_journal_discover_properties_to_renovate',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function propertiesToRenovate(string $_country): Response
    {
        return $this->renderPage('properties_to_renovate', $_country);
    }

    /**
     * Votre prochain cruuuuuuush immobilier.
     */
    #[Route(
        path: self::PATH.'/property-crush/',
        name: 'app_journal_discover_property_crush',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function propertyCrush(string $_country): Response
    {
        return $this->renderPage('property_crush', $_country);
    }

    /**
     * Les agences qui ont la cote, à Marseille (France) ou à Marrakech (Maroc).
     */
    #[Route(
        path: self::PATH.'/agency-spotlight/{city}/',
        name: 'app_journal_discover_agency_spotlight',
        requirements: [...self::REQUIREMENTS, 'city' => 'marseille|marrakech'],
        methods: ['GET']
    )]
    public function agencySpotlight(string $_country, string $city): Response
    {
        return $this->renderCityPage('agency_spotlight', $_country, $city);
    }

    /**
     * Top 4 des villes où investir.
     */
    #[Route(
        path: self::PATH.'/where-to-invest/',
        name: 'app_journal_discover_where_to_invest',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function whereToInvest(string $_country): Response
    {
        return $this->renderPage('where_to_invest', $_country);
    }

    /**
     * Devenez propriétaire pour moins de 50 000 € (France) ou 500 000 DH (Maroc).
     */
    #[Route(
        path: self::PATH.'/affordable-homes/',
        name: 'app_journal_discover_affordable_homes',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function affordableHomes(string $_country): Response
    {
        return $this->renderPage('affordable_homes', $_country);
    }

    /**
     * Vivre à la mer.
     */
    #[Route(
        path: self::PATH.'/coastal-living/',
        name: 'app_journal_discover_coastal_living',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function coastalLiving(string $_country): Response
    {
        return $this->renderPage('coastal_living', $_country);
    }

    /**
     * Le plaisir d’une maison à la campagne.
     */
    #[Route(
        path: self::PATH.'/country-living/',
        name: 'app_journal_discover_country_living',
        requirements: self::REQUIREMENTS,
        methods: ['GET']
    )]
    public function countryLiving(string $_country): Response
    {
        return $this->renderPage('country_living', $_country);
    }

    private function renderPage(string $page, string $country): Response
    {
        return $this->render('public/journal/discover/'.$page.'.html.twig', ['country' => $country]);
    }

    /**
     * Une seule ville par pays : après un changement de pays dans la modale, l’URL garde la ville
     * de l’ancien pays ; on redirige alors vers celle du pays courant.
     */
    private function renderCityPage(string $page, string $country, string $city): Response
    {
        $expectedCity = self::CITIES[$page][$country];

        if ($city !== $expectedCity) {
            return $this->redirectToRoute('app_journal_discover_'.$page, ['city' => $expectedCity]);
        }

        return $this->renderPage($page, $country);
    }
}
