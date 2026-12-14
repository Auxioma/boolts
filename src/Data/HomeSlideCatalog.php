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

namespace App\Data;

use App\Entity\HomeSlide;

/**
 * Cartes d'origine du slider de l'accueil pour la France et le Maroc.
 *
 * Ne sert qu'à l'installation (App\Service\HomeSlider\HomeSlideInstaller) : une fois
 * en base, les cartes se modifient uniquement dans le back-office.
 *
 * Chaque carte reprend le sujet de la page Discover vers laquelle elle pointe, et une
 * photo déjà créditée dans cette page (certaines sont sous licence Creative Commons).
 *
 * @phpstan-type Layer array<string, mixed>
 * @phpstan-type Slide array{country: string, row: string, name: string, linkPage: string, content: array<string, mixed>}
 */
final class HomeSlideCatalog
{
    private const string IMAGES = 'images/slider/builder/';

    private const string INK = '#0b0f14';

    /** Texte posé sur une photo. */
    private const array ON_PHOTO = ['color' => '#ffffff', 'shadow' => '0 1px 6px rgba(0, 0, 0, 0.35)'];

    /** Ordre des langues dans toutes les listes de textes ci-dessous. */
    private const array LOCALES = ['fr', 'en', 'es', 'de', 'pt', 'it', 'nl', 'hu'];

    /**
     * @return list<Slide>
     */
    public static function all(): array
    {
        $slides = [];

        foreach (['fr', 'ma'] as $country) {
            $slides[] = self::propertyCrush($country);
            $slides[] = self::editorsPicks($country);
            $slides[] = self::livingIn($country);
            $slides[] = self::toRenovate($country);
            $slides[] = self::coastalLiving($country);
            $slides[] = self::affordableHomes($country);
            $slides[] = self::whereToInvest($country);
            $slides[] = self::agencySpotlight($country);
            $slides[] = self::countryLiving($country);
        }

        return $slides;
    }

    // ---------- Rangée du haut : grandes cartes ----------

    /**
     * @return Slide
     */
    private static function propertyCrush(string $country): array
    {
        [$photos, $caption] = [
            'fr' => [
                ['photo-salon-blanc', 'photo-salon-rouge', 'photo-paris'],
                [
                    "Paris 6e, 3 chambres\n188 m², à louer", "Paris 6th, 3 bedrooms\n188 m², for rent",
                    "París 6.º, 3 dormitorios\n188 m², en alquiler", "Paris 6, 3 Schlafzimmer\n188 m², zu vermieten",
                    "Paris 6.º, 3 quartos\n188 m², para arrendar", "Parigi 6°, 3 camere\n188 m², in affitto",
                    "Parijs 6e, 3 slaapkamers\n188 m², te huur", "Párizs 6., 3 hálószoba\n188 m², kiadó",
                ],
            ],
            'ma' => [
                ['photo-riad', 'photo-riad', 'photo-riad'],
                [
                    'Riad au patio restauré', 'Riad with a restored patio', 'Riad con patio restaurado', 'Riad mit restauriertem Innenhof',
                    'Riade com pátio restaurado', 'Riad con patio restaurato', 'Riad met gerestaureerde patio', 'Riad felújított belső udvarral',
                ],
            ],
        ][$country];
        $white = ['color' => '#ffffff'];
        $title = $white + ['css' => 'overflow-wrap: anywhere'];
        $layers = [];

        // Trois photos empilées, décalées vers la droite comme un paquet de cartes.
        foreach ($photos as $index => $photo) {
            $offset = 10 * (2 - $index);
            $layers[] = self::image('Photo '.($index + 1), $photo,
                ['x' => 310 + $offset * 1.6, 'y' => 48 + $offset * 0.5, 'w' => 273, 'h' => 154 - $offset, 'radius' => 6, 'shadow' => '0 2px 10px rgba(0, 0, 0, 0.3)'],
                ['x' => 15 + $offset * 0.9, 'y' => 174 + $offset * 0.3, 'w' => 202, 'h' => 115 - $offset * 0.6, 'radius' => 5, 'shadow' => '0 2px 8px rgba(0, 0, 0, 0.3)'],
            );
        }

        $layers[] = self::text('Accroche',
            ['Votre prochain', 'Your next', 'Su próximo', 'Ihr nächster', 'A sua próxima', 'Il suo prossimo', 'Uw volgende', 'Következő'],
            ['x' => 16, 'y' => 15, 'w' => 270, 'h' => 24, 'fontSize' => 18] + $white,
            ['x' => 15, 'y' => 16, 'w' => 220, 'h' => 22, 'fontSize' => 17] + $white,
        );
        $layers[] = self::text('Titre',
            [
                'Cruuuuuuuuuuuuuuuuuuuuush', 'Cruuuuuuuuuuuuuuuuuuuuush', 'Flechazoooooooooooooooo', 'Cruuuuuuuuuuuuuuuuuuuuush',
                'Paixooooooooooooooonite', 'Colpoooo di fulmiiiiiine', 'Cruuuuuuuuuuuuuuuuuuuuush', 'Szereeeeeeeeeeeeeeeelem',
            ],
            ['x' => 16, 'y' => 42, 'w' => 240, 'h' => 150, 'fontSize' => 44, 'lineHeight' => 50] + $title,
            ['x' => 15, 'y' => 40, 'w' => 225, 'h' => 72, 'fontSize' => 26, 'lineHeight' => 35] + $title,
        );
        $layers[] = self::text('Fin de phrase',
            ['immobilier !', 'in real estate!', 'inmobiliario', 'für Immobilien!', 'imobiliária!', 'immobiliare!', 'in vastgoed!', 'az ingatlanpiacon!'],
            ['x' => 16, 'y' => 200, 'w' => 270, 'h' => 24, 'fontSize' => 18] + $white,
            ['x' => 15, 'y' => 117, 'w' => 220, 'h' => 22, 'fontSize' => 17] + $white,
        );
        $layers[] = self::text('Légende de la photo', $caption,
            ['x' => 310, 'y' => 218, 'w' => 300, 'h' => 50, 'fontSize' => 18, 'lineHeight' => 23] + $white,
            ['x' => 15, 'y' => 302, 'w' => 220, 'h' => 46, 'fontSize' => 16, 'lineHeight' => 21] + $white,
        );

        return self::slide($country, HomeSlide::ROW_TOP, 'Crush immobilier', 'property_crush',
            'radial-gradient(60% 95% at 76% 100%, #a91fb0 0%, rgba(169, 31, 176, 0) 100%), '
            .'radial-gradient(36% 75% at 52% 0%, #94268f 0%, rgba(148, 38, 143, 0) 100%), '
            .'radial-gradient(30% 50% at 0% 0%, #7d3440 0%, rgba(125, 52, 64, 0) 100%), '
            .'linear-gradient(#6c0000, #6c0000)',
            null, $layers);
    }

    /**
     * @return Slide
     */
    private static function editorsPicks(string $country): array
    {
        return self::largePhoto($country, 'Coups de cœur', 'editors_picks', $country.'-coups-de-coeur', [
            'Nos coups de cœur du mois.', 'Our favourites of the month.', 'Nuestros favoritos del mes.', 'Unsere Favoriten des Monats.',
            'Os nossos favoritos do mês.', 'I nostri preferiti del mese.', 'Onze favorieten van de maand.', 'A hónap kedvencei.',
        ]);
    }

    /**
     * @return Slide
     */
    private static function livingIn(string $country): array
    {
        $city = [
            'fr' => ['Bordeaux', 'Bordeaux', 'Burdeos', 'Bordeaux', 'Bordéus', 'Bordeaux', 'Bordeaux', 'Bordeaux-ban'],
            'ma' => ['Casablanca', 'Casablanca', 'Casablanca', 'Casablanca', 'Casablanca', 'Casablanca', 'Casablanca', 'Casablancában'],
        ][$country];

        return self::slide($country, HomeSlide::ROW_TOP, 'Vivre à '.$city[0], 'living_in', '#d9d9d9', $country.'-'.mb_strtolower($city[0]), [
            self::overlay(HomeSlide::ROW_TOP,
                'linear-gradient(180deg, rgba(0, 0, 0, 0.6) 10%, rgba(0, 0, 0, 0) 65%)',
                'linear-gradient(180deg, rgba(0, 0, 0, 0.6) 5%, rgba(0, 0, 0, 0) 50%)'),
            self::text('Accroche', ['Vivre à', 'Live in', 'Vivir en', 'Leben in', 'Viver em', 'Vivere a', 'Wonen in', 'Élet'],
                ['x' => 16, 'y' => 16, 'w' => 400, 'h' => 24, 'fontSize' => 18] + self::ON_PHOTO,
                ['x' => 15, 'y' => 16, 'w' => 220, 'h' => 22, 'fontSize' => 17] + self::ON_PHOTO),
            self::text('Ville', $city,
                ['x' => 16, 'y' => 40, 'w' => 450, 'h' => 50, 'fontSize' => 42, 'lineHeight' => 50] + self::ON_PHOTO,
                ['x' => 15, 'y' => 36, 'w' => 225, 'h' => 38, 'fontSize' => 30, 'lineHeight' => 36] + self::ON_PHOTO),
        ]);
    }

    /**
     * @return Slide
     */
    private static function toRenovate(string $country): array
    {
        $title = [
            'Des biens à rénover', 'Properties to renovate', 'Inmuebles para reformar', 'Immobilien zum Renovieren',
            'Imóveis para renovar', 'Immobili da ristrutturare', 'Te renoveren woningen', 'Felújítandó ingatlanok',
        ];

        if ('ma' === $country) {
            return self::largePhoto($country, 'Biens à rénover', 'properties_to_renovate', 'ma-renover', $title);
        }

        $ink = ['color' => self::INK];

        return self::slide($country, HomeSlide::ROW_TOP, 'Biens à rénover', 'properties_to_renovate', '#fded9b', null, [
            self::image('Rubans', 'illustration-rubans',
                ['x' => 36.67, 'y' => 0, 'w' => 200, 'h' => 156.67],
                ['x' => 196, 'y' => 0, 'w' => 200, 'h' => 156.67]),
            self::image('Personnage', 'illustration-renover',
                ['x' => 378, 'y' => 73, 'w' => 294, 'h' => 301],
                ['x' => 38, 'y' => 188, 'w' => 256, 'h' => 262]),
            self::text('Pays', self::countryName($country),
                ['x' => 413, 'y' => 16, 'w' => 200, 'h' => 24, 'align' => 'right', 'fontSize' => 18] + $ink,
                ['x' => 15, 'y' => 16, 'w' => 140, 'h' => 22, 'fontSize' => 17] + $ink),
            self::text('Titre', $title,
                ['x' => 16, 'y' => 208, 'w' => 350, 'h' => 130, 'valign' => 'bottom', 'fontSize' => 42, 'lineHeight' => 43] + $ink,
                ['x' => 15, 'y' => 44, 'w' => 185, 'h' => 105, 'fontSize' => 27, 'lineHeight' => 32] + $ink),
        ]);
    }

    // ---------- Rangée du bas : petites cartes ----------

    /**
     * @return Slide
     */
    private static function coastalLiving(string $country): array
    {
        $cities = [
            'fr' => [
                "Biarritz – Nice\nMarseille – Arcachon", "Biarritz – Nice\nMarseille – Arcachon",
                "Biarritz – Niza\nMarsella – Arcachon", "Biarritz – Nizza\nMarseille – Arcachon",
                "Biarritz – Nice\nMarselha – Arcachon", "Biarritz – Nizza\nMarsiglia – Arcachon",
                "Biarritz – Nice\nMarseille – Arcachon", "Biarritz – Nizza\nMarseille – Arcachon",
            ],
            'ma' => [
                "Agadir – Essaouira\nTanger – Dar Bouazza", "Agadir – Essaouira\nTangier – Dar Bouazza",
                "Agadir – Esauira\nTánger – Dar Bouazza", "Agadir – Essaouira\nTanger – Dar Bouazza",
                "Agadir – Essaouira\nTânger – Dar Bouazza", "Agadir – Essaouira\nTangeri – Dar Bouazza",
                "Agadir – Essaouira\nTanger – Dar Bouazza", "Agadir – Essaouira\nTanger – Dar Bouazza",
            ],
        ][$country];

        return self::smallPhoto($country, 'Vivre à la mer', 'coastal_living', $country.'-mer', 1,
            ['Vivre', 'Live', 'Vivir', 'Leben', 'Viver', 'Vivere', 'Wonen', 'Élet'],
            ['à la mer', 'by the sea', 'junto al mar', 'am Meer', 'junto ao mar', 'al mare', 'aan zee', 'a tengernél'],
            [self::text('Villes', $cities,
                ['x' => 16, 'y' => 150, 'w' => 190, 'h' => 49, 'valign' => 'bottom', 'fontSize' => 14, 'lineHeight' => 18] + self::ON_PHOTO,
                ['x' => 16, 'y' => 78, 'w' => 165, 'h' => 80, 'fontSize' => 14, 'lineHeight' => 19] + self::ON_PHOTO)],
        );
    }

    /**
     * @return Slide
     */
    private static function affordableHomes(string $country): array
    {
        [$price, $photo, $text] = [
            'fr' => ['50 000 €', 'photo-longere', [
                'Devenez propriétaire en France pour moins de', 'Become a homeowner in France for less than',
                'Sea propietario en Francia por menos de', 'Eigentum in Frankreich für weniger als',
                'Torne-se proprietário em França por menos de', 'Diventi proprietario in Francia con meno di',
                'Word eigenaar in Frankrijk voor minder dan', 'Legyen tulajdonos Franciaországban ennyi alatt:',
            ]],
            'ma' => ['500 000 DH', 'photo-art-deco', [
                'Devenez propriétaire au Maroc pour moins de', 'Become a homeowner in Morocco for less than',
                'Sea propietario en Marruecos por menos de', 'Eigentum in Marokko für weniger als',
                'Torne-se proprietário em Marrocos por menos de', 'Diventi proprietario in Marocco con meno di',
                'Word eigenaar in Marokko voor minder dan', 'Legyen tulajdonos Marokkóban ennyi alatt:',
            ]],
        ][$country];
        $ink = ['color' => self::INK];
        $card = ['radius' => 7, 'shadow' => '0 0 14px rgba(0, 0, 0, 0.2)'];

        return self::slide($country, HomeSlide::ROW_BOTTOM, 'Petits budgets', 'affordable_homes', 'linear-gradient(110deg, #ffbcbc 5%, #5630cf 100%)', null, [
            self::image('Photo', $photo,
                ['x' => 250, 'y' => 16, 'w' => 117, 'h' => 117] + $card,
                ['x' => 16, 'y' => 166, 'w' => 156, 'h' => 102] + $card),
            self::text('Accroche', $text,
                ['x' => 16, 'y' => 16, 'w' => 220, 'h' => 64, 'valign' => 'bottom', 'fontSize' => 18, 'lineHeight' => 21] + $ink,
                ['x' => 16, 'y' => 14, 'w' => 165, 'h' => 106, 'valign' => 'bottom', 'fontSize' => 17, 'lineHeight' => 21] + $ink),
            self::text('Prix', array_fill(0, \count(self::LOCALES), $price),
                ['x' => 16, 'y' => 82, 'w' => 230, 'h' => 48, 'fontSize' => 'ma' === $country ? 36 : 42, 'lineHeight' => 48] + $ink,
                ['x' => 16, 'y' => 122, 'w' => 165, 'h' => 36, 'fontSize' => 'ma' === $country ? 25 : 31, 'lineHeight' => 36] + $ink),
        ]);
    }

    /**
     * @return Slide
     */
    private static function whereToInvest(string $country): array
    {
        return self::smallPhoto($country, 'Où investir', 'where_to_invest', $country.'-investir', 2,
            [
                'Top 4 des villes où investir', 'Top 4 cities to invest in', 'Las 4 mejores ciudades para invertir', 'Top 4 der Städte zum Investieren',
                'Top 4 das cidades para investir', 'Le 4 migliori città in cui investire', 'Top 4 van steden om te investeren', 'A 4 legjobb város befektetéshez',
            ],
            [
                'fr' => ['en France', 'France', 'en Francia', 'in Frankreich', 'em França', 'in Francia', 'in Frankrijk', 'Franciaország'],
                'ma' => ['au Maroc', 'Morocco', 'en Marruecos', 'in Marokko', 'em Marrocos', 'in Marocco', 'in Marokko', 'Marokkó'],
            ][$country],
        );
    }

    /**
     * @return Slide
     */
    private static function agencySpotlight(string $country): array
    {
        $title = [
            'Les agences qui ont la cote', 'Trending agencies', 'Las agencias mejor valoradas', 'Die gefragtesten Agenturen',
            'As agências mais bem cotadas', 'Le agenzie più apprezzate', 'De populairste makelaars', 'A legnépszerűbb irodák',
        ];

        if ('fr' === $country) {
            return self::slide($country, HomeSlide::ROW_BOTTOM, 'Agences à Marseille', 'agency_spotlight', '#24445c', 'fr-agences', [
                self::smallOverlay(),
                self::text('Ville', ['Marseille', 'Marseille', 'Marsella', 'Marseille', 'Marselha', 'Marsiglia', 'Marseille', 'Marseille'],
                    ['x' => 16, 'y' => 16, 'w' => 250, 'h' => 22, 'fontSize' => 18] + self::ON_PHOTO,
                    ['x' => 16, 'y' => 18, 'w' => 160, 'h' => 22, 'fontSize' => 18] + self::ON_PHOTO),
                self::text('Titre', $title,
                    ['x' => 16, 'y' => 44, 'w' => 250, 'h' => 110, 'fontSize' => 32, 'lineHeight' => 35] + self::ON_PHOTO,
                    ['x' => 16, 'y' => 46, 'w' => 162, 'h' => 100, 'fontSize' => 22, 'lineHeight' => 26] + self::ON_PHOTO),
            ]);
        }

        $layers = [self::overlay(HomeSlide::ROW_BOTTOM, 'rgba(0, 0, 0, 0.5)', 'rgba(0, 0, 0, 0.5)')];
        $agencies = [
            ['logo-vaneau', "Vaneau\nMaroc", "Vaneau\nMorocco"],
            ['logo-sothebys', "Sotheby’s\nMorocco", "Sotheby’s\nMorocco"],
            ['logo-laforain', "Laforain\nImmobilier", "Laforain\nImmobilier"],
        ];

        foreach ($agencies as $index => [$logo, $nameFr, $name]) {
            $layers[] = self::image('Logo '.($index + 1), $logo,
                ['x' => 16, 'y' => 16 + 57 * $index, 'w' => 36, 'h' => 36],
                ['x' => 16, 'y' => 118 + 50 * $index, 'w' => 36, 'h' => 36]);
            $layers[] = self::text('Agence '.($index + 1), [$nameFr, ...array_fill(0, \count(self::LOCALES) - 1, $name)],
                ['x' => 62, 'y' => 16 + 57 * $index, 'w' => 115, 'h' => 36, 'valign' => 'middle', 'fontSize' => 16, 'lineHeight' => 18] + self::ON_PHOTO,
                ['x' => 61, 'y' => 118 + 50 * $index, 'w' => 115, 'h' => 36, 'valign' => 'middle', 'fontSize' => 16, 'lineHeight' => 18] + self::ON_PHOTO);
        }

        return self::slide($country, HomeSlide::ROW_BOTTOM, 'Agences à Marrakech', 'agency_spotlight', '#24445c', 'ma-agences', [
            ...$layers,
            self::text('Ville', ['Marrakech', 'Marrakesh', 'Marrakech', 'Marrakesch', 'Marraquexe', 'Marrakech', 'Marrakesh', 'Marrákes'],
                ['x' => 207, 'y' => 16, 'w' => 160, 'h' => 22, 'align' => 'right', 'fontSize' => 18] + self::ON_PHOTO,
                ['x' => 16, 'y' => 18, 'w' => 160, 'h' => 22, 'fontSize' => 18] + self::ON_PHOTO),
            self::text('Titre', $title,
                ['x' => 165, 'y' => 46, 'w' => 202, 'h' => 100, 'align' => 'right', 'fontSize' => 27, 'lineHeight' => 30] + self::ON_PHOTO,
                ['x' => 16, 'y' => 46, 'w' => 165, 'h' => 66, 'fontSize' => 18, 'lineHeight' => 21] + self::ON_PHOTO),
        ]);
    }

    /**
     * @return Slide
     */
    private static function countryLiving(string $country): array
    {
        $onPhoto = 'ma' === $country;
        $style = $onPhoto ? self::ON_PHOTO : ['color' => self::INK];

        return self::slide($country, HomeSlide::ROW_BOTTOM, 'Maisons à la campagne', 'country_living', '#bde7c5', $country.'-campagne', [
            ...($onPhoto ? [self::smallOverlay()] : []),
            self::text('Pays', self::countryName($country),
                ['x' => 16, 'y' => 16, 'w' => 220, 'h' => 22, 'fontSize' => 18] + $style,
                ['x' => 16, 'y' => 18, 'w' => 160, 'h' => 22, 'fontSize' => 18] + $style),
            self::text('Accroche', ['Des maisons à la', 'Houses in the', 'Casas en el', 'Häuser auf dem', 'Casas no', 'Case in', 'Huizen op het', 'Házak'],
                ['x' => 16, 'y' => 46, 'w' => 220, 'h' => 22, 'fontSize' => 18] + $style,
                ['x' => 16, 'y' => 48, 'w' => 160, 'h' => 22, 'fontSize' => 18] + $style),
            self::text('Titre', ['Campagne', 'Countryside', 'Campo', 'Land', 'Campo', 'Campagna', 'Platteland', 'Vidéken'],
                ['x' => 16, 'y' => 66, 'w' => 245, 'h' => 48, 'fontSize' => 40, 'lineHeight' => 48] + $style,
                ['x' => 16, 'y' => 68, 'w' => 168, 'h' => 34, 'fontSize' => 26, 'lineHeight' => 34] + $style),
        ]);
    }

    // ---------- Gabarits ----------

    /**
     * Grande carte photo : pays en haut à droite, titre en bas à gauche.
     *
     * @param list<string> $title
     *
     * @return Slide
     */
    private static function largePhoto(string $country, string $name, string $page, string $image, array $title): array
    {
        return self::slide($country, HomeSlide::ROW_TOP, $name, $page, '#d9d9d9', $image, [
            self::overlay(HomeSlide::ROW_TOP,
                'linear-gradient(180deg, rgba(0, 0, 0, 0.5) 5%, rgba(0, 0, 0, 0) 35%), linear-gradient(0deg, rgba(0, 0, 0, 0.65) 5%, rgba(0, 0, 0, 0) 60%)',
                'linear-gradient(180deg, rgba(0, 0, 0, 0.65) 10%, rgba(0, 0, 0, 0) 60%)'),
            self::text('Pays', self::countryName($country),
                ['x' => 413, 'y' => 16, 'w' => 200, 'h' => 24, 'align' => 'right', 'fontSize' => 18] + self::ON_PHOTO,
                ['x' => 15, 'y' => 16, 'w' => 220, 'h' => 22, 'fontSize' => 17] + self::ON_PHOTO),
            self::text('Titre', $title,
                ['x' => 16, 'y' => 208, 'w' => 400, 'h' => 130, 'valign' => 'bottom', 'fontSize' => 42, 'lineHeight' => 43] + self::ON_PHOTO,
                ['x' => 15, 'y' => 44, 'w' => 220, 'h' => 105, 'fontSize' => 29, 'lineHeight' => 34] + self::ON_PHOTO),
        ]);
    }

    /**
     * Petite carte photo : accroche (une ou deux lignes) et titre en haut à gauche.
     *
     * @param list<string> $kicker
     * @param list<string> $title
     * @param list<Layer>  $extraLayers
     *
     * @return Slide
     */
    private static function smallPhoto(string $country, string $name, string $page, string $image, int $kickerLines, array $kicker, array $title, array $extraLayers = []): array
    {
        $singleLine = 1 === $kickerLines;

        return self::slide($country, HomeSlide::ROW_BOTTOM, $name, $page, '#24445c', $image, [
            self::smallOverlay(),
            self::text('Accroche', $kicker,
                ['x' => 16, 'y' => 16, 'w' => 200, 'h' => $singleLine ? 22 : 44, 'valign' => 'bottom', 'fontSize' => 18, 'lineHeight' => 21] + self::ON_PHOTO,
                ['x' => 16, 'y' => 16, 'w' => 165, 'h' => $singleLine ? 22 : 63, 'valign' => 'bottom', 'fontSize' => 16, 'lineHeight' => 21] + self::ON_PHOTO),
            self::text('Titre', $title,
                ['x' => 16, 'y' => $singleLine ? 36 : 58, 'w' => 320, 'h' => 48, 'fontSize' => 38, 'lineHeight' => 46] + self::ON_PHOTO,
                ['x' => 16, 'y' => $singleLine ? 38 : 80, 'w' => 168, 'h' => 36, 'fontSize' => 23, 'lineHeight' => 32] + self::ON_PHOTO),
            ...$extraLayers,
        ]);
    }

    /**
     * @param list<Layer> $layers
     *
     * @return Slide
     */
    private static function slide(string $country, string $row, string $name, string $linkPage, string $css, ?string $image, array $layers): array
    {
        $large = HomeSlide::ROW_TOP === $row;
        $button = [
            'fontSize' => 16, 'fontWeight' => 700, 'lineHeight' => 24, 'color' => '#5d00ff', 'background' => '#ffffff',
            'paddingX' => 16, 'paddingY' => 10, 'radius' => 50, 'shadow' => '0 0 7px rgba(0, 0, 0, 0.25)',
        ];
        // Sans texte : le bouton affiche la traduction « Voir plus » du site.
        $layers[] = [
            'type' => 'button',
            'name' => 'Bouton',
            'text' => [],
            'icon' => true,
            'desktop' => ['x' => $large ? 393.33 : 146.93, 'y' => $large ? 294 : 155, 'w' => 220, 'h' => 44, 'align' => 'right'] + $button,
            'mobile' => ['x' => $large ? 14 : 4, 'y' => $large ? 390 : 278, 'w' => $large ? 220 : 180, 'h' => 44, 'align' => $large ? 'right' : 'center'] + $button,
        ];

        return [
            'country' => $country,
            'row' => $row,
            'name' => $name,
            'linkPage' => $linkPage,
            'content' => [
                'background' => [
                    'desktop' => ['css' => $css, 'image' => null === $image ? '' : self::IMAGES.$image.'-pc.webp'],
                    'mobile' => ['css' => $css, 'image' => null === $image ? '' : self::IMAGES.$image.'-mobile.webp'],
                ],
                'layers' => $layers,
            ],
        ];
    }

    /**
     * @param list<string>         $texts   dans l'ordre de self::LOCALES
     * @param array<string, mixed> $desktop
     * @param array<string, mixed> $mobile
     *
     * @return Layer
     */
    private static function text(string $name, array $texts, array $desktop, array $mobile): array
    {
        return [
            'type' => 'text',
            'name' => $name,
            'text' => array_combine(self::LOCALES, $texts),
            'desktop' => $desktop + ['lineHeight' => 22, 'fontWeight' => 700],
            'mobile' => $mobile + ['lineHeight' => 21, 'fontWeight' => 700],
        ];
    }

    /**
     * @param array<string, mixed> $desktop
     * @param array<string, mixed> $mobile
     *
     * @return Layer
     */
    private static function image(string $name, string $image, array $desktop, array $mobile): array
    {
        return ['type' => 'image', 'name' => $name, 'src' => self::IMAGES.$image.'.webp', 'desktop' => $desktop, 'mobile' => $mobile];
    }

    /**
     * Voile plein cadre qui assure la lisibilité des textes sur une photo.
     *
     * @return Layer
     */
    private static function overlay(string $row, string $desktop, string $mobile): array
    {
        [$desktopSize, $mobileSize] = HomeSlide::ROW_TOP === $row ? [[630, 354], [250, 450]] : [[383, 215], [188, 338]];

        return [
            'type' => 'shape',
            'name' => 'Voile',
            'desktop' => ['w' => $desktopSize[0], 'h' => $desktopSize[1], 'background' => $desktop],
            'mobile' => ['w' => $mobileSize[0], 'h' => $mobileSize[1], 'background' => $mobile],
        ];
    }

    /**
     * @return Layer
     */
    private static function smallOverlay(): array
    {
        return self::overlay(HomeSlide::ROW_BOTTOM,
            'linear-gradient(100deg, rgba(0, 0, 0, 0.7) 10%, rgba(0, 0, 0, 0) 80%)',
            'linear-gradient(180deg, rgba(0, 0, 0, 0.7) 10%, rgba(0, 0, 0, 0) 65%)');
    }

    /**
     * @return list<string>
     */
    private static function countryName(string $country): array
    {
        return 'fr' === $country
            ? ['France', 'France', 'Francia', 'Frankreich', 'França', 'Francia', 'Frankrijk', 'Franciaország']
            : ['Maroc', 'Morocco', 'Marruecos', 'Marokko', 'Marrocos', 'Marocco', 'Marokko', 'Marokkó'];
    }
}
