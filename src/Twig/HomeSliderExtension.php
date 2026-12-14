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

use App\Controller\Public\Journal\DiscoverController;
use App\Entity\HomeSlide;
use App\Repository\HomeSlideRepository;
use App\Service\HomeSlider\SlideStyler;
use App\Service\Intl\UrlCountryResolver;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Affichage des cartes du slider de l'accueil composées dans le back-office.
 *
 * {{ home_slides('fr') }} → cartes actives du pays : {top: […], bottom: […]}.
 */
final class HomeSliderExtension extends AbstractExtension
{
    public function __construct(
        private readonly HomeSlideRepository $homeSlideRepository,
        private readonly SlideStyler $slideStyler,
        private readonly Packages $packages,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('home_slides', $this->slides(...)),
            new TwigFunction('home_slide_url', $this->url(...)),
            new TwigFunction('home_slide_image', $this->image(...)),
            new TwigFunction('home_slide_text', $this->text(...)),
            new TwigFunction('home_slide_box_style', $this->slideStyler->box(...)),
            new TwigFunction('home_slide_content_style', $this->slideStyler->content(...)),
            new TwigFunction('home_slide_background_style', $this->slideStyler->backgroundImage(...)),
        ];
    }

    /**
     * @return array{top: list<HomeSlide>, bottom: list<HomeSlide>}
     */
    public function slides(string $country): array
    {
        return $this->homeSlideRepository->findByCountryGroupedByRow($country, true);
    }

    /**
     * Lien du bouton : page Discover du pays de la carte, sinon adresse libre.
     */
    public function url(HomeSlide $slide, string $locale): string
    {
        $page = $slide->getLinkPage();

        if (null === $page) {
            return $slide->getLinkUrl() ?? '#';
        }

        $city = DiscoverController::CITIES[$page][$slide->getCountry()] ?? null;

        return $this->urlGenerator->generate('app_journal_discover_'.$page, [
            '_locale' => $locale,
            UrlCountryResolver::ROUTE_PARAM => $slide->getCountry(),
        ] + (null === $city ? [] : ['city' => $city]));
    }

    public function image(string $path): string
    {
        return str_starts_with($path, '/') ? $path : $this->packages->getUrl($path);
    }

    /**
     * Texte d'un calque dans la langue demandée, à défaut en anglais puis en français.
     *
     * @param array<string, string> $texts
     */
    public function text(array $texts, string $locale): string
    {
        foreach ([$locale, 'en', 'fr'] as $candidate) {
            if ('' !== ($texts[$candidate] ?? '')) {
                return $texts[$candidate];
            }
        }

        return '';
    }
}
