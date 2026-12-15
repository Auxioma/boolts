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

namespace App\Twig;

use App\Service\FooterCitiesProvider;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Intl\Countries;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * {{ footer_cities() }} → les 18 plus grandes villes du pays du site, traduites selon la locale.
 * {{ footer_cities_country_slug() }} → slug du pays de ces villes dans la langue du site (ex. « italie »),
 * utilisé par les liens de recherche par ville (app_public_search_city).
 */
final class FooterCitiesExtension extends AbstractExtension
{
    public function __construct(
        private readonly FooterCitiesProvider $footerCitiesProvider,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('footer_cities', $this->footerCitiesProvider->getCities(...)),
            new TwigFunction('footer_cities_country_slug', $this->getCountrySlug(...)),
        ];
    }

    public function getCountrySlug(): string
    {
        $locale = $this->requestStack->getCurrentRequest()?->getLocale() ?? 'en';

        return (new AsciiSlugger())
            ->slug(Countries::getName($this->footerCitiesProvider->getCitiesCountryCode(), $locale))
            ->lower()
            ->toString();
    }
}
