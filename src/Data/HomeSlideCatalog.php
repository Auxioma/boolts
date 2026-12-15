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
 * Chaque carte reprend le sujet de la page Discover vers laquelle elle pointe. Pour la
 * France, les photos sont déjà créditées dans cette page (certaines sont sous licence
 * Creative Commons) ; pour le Maroc, les visuels viennent de la maquette Figma.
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
                ['photo-riad-1', 'photo-riad-2', 'photo-riad-3'],
                [
                    'Magnifique riad marocain avec patio et piscine – Charme authentique à Marrakech',
                    'Beautiful Moroccan riad with patio and pool – Authentic charm in Marrakesh',
                    'Magnífico riad marroquí con patio y piscina – Encanto auténtico en Marrakech',
                    'Prächtiger Riad mit Innenhof und Pool – Authentischer Charme in Marrakesch',
                    'Magnífico riade marroquino com pátio e piscina – Charme autêntico em Marraquexe',
                    'Magnifico riad marocchino con patio e piscina – Fascino autentico a Marrakech',
                    'Prachtige Marokkaanse riad met patio en zwembad – Authentieke charme in Marrakesh',
                    'Gyönyörű marokkói riad belső udvarral és medencével – Autentikus báj Marrákesben',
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
            ['x' => 310, 'y' => 218, 'w' => 300, 'h' => 'ma' === $country ? 69 : 50, 'fontSize' => 18, 'lineHeight' => 23] + $white,
            ['x' => 15, 'y' => 302, 'w' => 220, 'h' => 'ma' === $country ? 84 : 46, 'fontSize' => 16, 'lineHeight' => 21] + $white,
        );

        $background = [
            'fr' => 'radial-gradient(60% 95% at 76% 100%, #a91fb0 0%, rgba(169, 31, 176, 0) 100%), '
                .'radial-gradient(36% 75% at 52% 0%, #94268f 0%, rgba(148, 38, 143, 0) 100%), '
                .'radial-gradient(30% 50% at 0% 0%, #7d3440 0%, rgba(125, 52, 64, 0) 100%), '
                .'linear-gradient(#6c0000, #6c0000)',
            'ma' => 'radial-gradient(40% 75% at 4% 82%, #c01ae0 0%, rgba(192, 26, 224, 0) 100%), '
                .'radial-gradient(62% 70% at 36% 100%, #b21fc4 0%, rgba(178, 31, 196, 0) 100%), '
                .'radial-gradient(34% 85% at 42% 0%, #8a1f80 0%, rgba(138, 31, 128, 0) 100%), '
                .'radial-gradient(30% 50% at 0% 0%, #7d3440 0%, rgba(125, 52, 64, 0) 100%), '
                .'linear-gradient(#6c0000, #6c0000)',
        ][$country];

        return self::slide($country, HomeSlide::ROW_TOP, 'Crush immobilier', 'property_crush',
            $background,
            null, $layers);
    }

    /**
     * @return Slide
     */
    private static function editorsPicks(string $country): array
    {
        return self::largePhoto($country, 'Coups de cœur', 'editors_picks', $country.'-coups-de-coeur', [
            'fr' => [
                'Nos coups de cœur du mois.', 'Our favourites of the month.', 'Nuestros favoritos del mes.', 'Unsere Favoriten des Monats.',
                'Os nossos favoritos do mês.', 'I nostri preferiti del mese.', 'Onze favorieten van de maand.', 'A hónap kedvencei.',
            ],
            'ma' => [
                'Nos coups de cœur du moment', 'Our favourites of the moment', 'Nuestros favoritos del momento', 'Unsere aktuellen Favoriten',
                'Os nossos favoritos do momento', 'I nostri preferiti del momento', 'Onze favorieten van dit moment', 'Aktuális kedvenceink',
            ],
        ][$country]);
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
        if ('ma' === $country) {
            return self::slide($country, HomeSlide::ROW_BOTTOM, 'Vivre à la mer', 'coastal_living', '#24445c', 'ma-mer', [
                self::smallOverlay(),
                self::text('Villes', [
                    "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida", "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida",
                    "Taghazout – Esauira\nSafí – Agadir\nEl Yadida", "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida",
                    "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida", "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida",
                    "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida", "Taghazout – Essaouira\nSafi – Agadir\nEl Jadida",
                ],
                    ['x' => 16, 'y' => 16, 'w' => 230, 'h' => 69, 'fontSize' => 18, 'lineHeight' => 23] + self::ON_PHOTO,
                    ['x' => 16, 'y' => 74, 'w' => 167, 'h' => 92, 'fontSize' => 18, 'lineHeight' => 23] + self::ON_PHOTO),
                self::text('Accroche', ['Vivre', 'Live', 'Vivir junto', 'Leben', 'Viver junto', 'Vivere', 'Wonen', 'Élet a'],
                    ['x' => 16, 'y' => 137, 'w' => 200, 'h' => 22, 'fontSize' => 18] + self::ON_PHOTO,
                    ['x' => 16, 'y' => 16, 'w' => 165, 'h' => 22, 'fontSize' => 18] + self::ON_PHOTO),
                self::text('Titre', ['à la mer', 'by the sea', 'al mar', 'am Meer', 'ao mar', 'al mare', 'aan zee', 'tengernél'],
                    ['x' => 16, 'y' => 157, 'w' => 230, 'h' => 42, 'fontSize' => 38, 'lineHeight' => 42] + self::ON_PHOTO,
                    ['x' => 16, 'y' => 36, 'w' => 168, 'h' => 32, 'fontSize' => 30, 'lineHeight' => 32] + self::ON_PHOTO),
            ]);
        }

        return self::smallPhoto($country, 'Vivre à la mer', 'coastal_living', 'fr-mer', 1,
            ['Vivre', 'Live', 'Vivir', 'Leben', 'Viver', 'Vivere', 'Wonen', 'Élet'],
            ['à la mer', 'by the sea', 'junto al mar', 'am Meer', 'junto ao mar', 'al mare', 'aan zee', 'a tengernél'],
            [self::text('Villes', [
                "Biarritz – Nice\nMarseille – Arcachon", "Biarritz – Nice\nMarseille – Arcachon",
                "Biarritz – Niza\nMarsella – Arcachon", "Biarritz – Nizza\nMarseille – Arcachon",
                "Biarritz – Nice\nMarselha – Arcachon", "Biarritz – Nizza\nMarsiglia – Arcachon",
                "Biarritz – Nice\nMarseille – Arcachon", "Biarritz – Nizza\nMarseille – Arcachon",
            ],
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
            'ma' => ['500 000 MAD', 'photo-villa-maroc', [
                'Devenez propriétaire pour moins de', 'Become a homeowner for less than',
                'Sea propietario por menos de', 'Eigentum für weniger als',
                'Torne-se proprietário por menos de', 'Diventi proprietario con meno di',
                'Word eigenaar voor minder dan', 'Legyen tulajdonos ennyi alatt:',
            ]],
        ][$country];
        $ink = ['color' => self::INK];
        $card = ['radius' => 7, 'shadow' => '0 0 14px rgba(0, 0, 0, 0.2)'];

        if ('ma' === $country) {
            return self::slide($country, HomeSlide::ROW_BOTTOM, 'Petits budgets', 'affordable_homes', 'linear-gradient(110deg, #ffbcbc 5%, #5630cf 100%)', null, [
                self::image('Photo', $photo,
                    ['x' => 250, 'y' => 16, 'w' => 117, 'h' => 117] + $card,
                    ['x' => 16, 'y' => 156, 'w' => 156, 'h' => 104] + $card),
                self::text('Accroche', $text,
                    ['x' => 16, 'y' => 16, 'w' => 195, 'h' => 63, 'fontSize' => 18, 'lineHeight' => 21] + $ink,
                    ['x' => 16, 'y' => 16, 'w' => 165, 'h' => 63, 'valign' => 'bottom', 'fontSize' => 18, 'lineHeight' => 21] + $ink),
                self::text('Prix', array_fill(0, \count(self::LOCALES), $price),
                    ['x' => 16, 'y' => 79, 'w' => 230, 'h' => 48, 'fontSize' => 31, 'lineHeight' => 48] + $ink,
                    ['x' => 16, 'y' => 79, 'w' => 168, 'h' => 29, 'fontSize' => 23, 'lineHeight' => 29] + $ink),
            ]);
        }

        return self::slide($country, HomeSlide::ROW_BOTTOM, 'Petits budgets', 'affordable_homes', 'linear-gradient(110deg, #ffbcbc 5%, #5630cf 100%)', null, [
            self::image('Photo', $photo,
                ['x' => 250, 'y' => 16, 'w' => 117, 'h' => 117] + $card,
                ['x' => 16, 'y' => 166, 'w' => 156, 'h' => 102] + $card),
            self::text('Accroche', $text,
                ['x' => 16, 'y' => 16, 'w' => 220, 'h' => 64, 'valign' => 'bottom', 'fontSize' => 18, 'lineHeight' => 21] + $ink,
                ['x' => 16, 'y' => 14, 'w' => 165, 'h' => 106, 'valign' => 'bottom', 'fontSize' => 17, 'lineHeight' => 21] + $ink),
            self::text('Prix', array_fill(0, \count(self::LOCALES), $price),
                ['x' => 16, 'y' => 82, 'w' => 230, 'h' => 48, 'fontSize' => 42, 'lineHeight' => 48] + $ink,
                ['x' => 16, 'y' => 122, 'w' => 165, 'h' => 36, 'fontSize' => 31, 'lineHeight' => 36] + $ink),
        ]);
    }

    /**
     * @return Slide
     */
    private static function whereToInvest(string $country): array
    {
        if ('ma' === $country) {
            $white = ['color' => '#ffffff'];

            return self::slide($country, HomeSlide::ROW_BOTTOM, 'Où investir', 'where_to_invest', '#038dcb', 'ma-investir', [
                self::text('Accroche', [
                    "Top 4 des villes\noù investir", "Top 4 cities\nto invest in", "Top 4 de ciudades\npara invertir en", "Top 4 der Städte\nzum Investieren in",
                    "Top 4 das cidades\npara investir em", "Le 4 migliori città\nper investire in", "Top 4 van steden\nom te investeren in", "A 4 legjobb város\nbefektetéshez",
                ],
                    ['x' => 16, 'y' => 109, 'w' => 210, 'h' => 42, 'fontSize' => 18, 'lineHeight' => 21] + $white,
                    ['x' => 16, 'y' => 16, 'w' => 170, 'h' => 42, 'fontSize' => 18, 'lineHeight' => 21] + $white),
                self::text('Titre', ['au Maroc', 'Morocco', 'Marruecos', 'Marokko', 'Marrocos', 'Marocco', 'Marokko', 'Marokkó'],
                    ['x' => 16, 'y' => 148, 'w' => 230, 'h' => 53, 'fontSize' => 38, 'lineHeight' => 53] + $white,
                    ['x' => 16, 'y' => 58, 'w' => 168, 'h' => 38, 'fontSize' => 30, 'lineHeight' => 38] + $white),
            ]);
        }

        return self::smallPhoto($country, 'Où investir', 'where_to_invest', 'fr-investir', 2,
            [
                'Top 4 des villes où investir', 'Top 4 cities to invest in', 'Las 4 mejores ciudades para invertir', 'Top 4 der Städte zum Investieren',
                'Top 4 das cidades para investir', 'Le 4 migliori città in cui investire', 'Top 4 van steden om te investeren', 'A 4 legjobb város befektetéshez',
            ],
            ['en France', 'France', 'en Francia', 'in Frankreich', 'em França', 'in Francia', 'in Frankrijk', 'Franciaország'],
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

        // Le titre hongrois habituel est trop long à côté de la liste des agences.
        $title[7] = 'Népszerű irodák';
        $layers = [self::overlay(HomeSlide::ROW_BOTTOM, 'rgba(0, 0, 0, 0.5)', 'rgba(0, 0, 0, 0.5)')];
        $agencies = [
            ['logo-immobilier-sans-frontieres', "L’immobilier\nsans\nfrontières", 16, 106, 54],
            ['logo-sothebys', "Sotheby’s\nMorocco", 90, 172, 36],
            ['logo-laforain', "Laforain\nImmobilier", 146, 220, 36],
        ];

        // y (ordinateur), y (mobile) et hauteur du nom ; le logo est centré dessus.
        foreach ($agencies as $index => [$logo, $name, $desktopY, $mobileY, $height]) {
            $logoOffset = ($height - 36) / 2;
            $layers[] = self::image('Logo '.($index + 1), $logo,
                ['x' => 16, 'y' => $desktopY + $logoOffset, 'w' => 36, 'h' => 36],
                ['x' => 16, 'y' => $mobileY + $logoOffset, 'w' => 36, 'h' => 36]);
            $layers[] = self::text('Agence '.($index + 1), array_fill(0, \count(self::LOCALES), $name),
                ['x' => 63, 'y' => $desktopY, 'w' => 115, 'h' => $height, 'valign' => 'middle', 'fontSize' => 18, 'lineHeight' => 18] + self::ON_PHOTO,
                ['x' => 62, 'y' => $mobileY, 'w' => 120, 'h' => $height, 'valign' => 'middle', 'fontSize' => 18, 'lineHeight' => 18] + self::ON_PHOTO);
        }

        return self::slide($country, HomeSlide::ROW_BOTTOM, 'Agences à Marrakech', 'agency_spotlight', '#24445c', 'ma-agences', [
            ...$layers,
            self::text('Ville', ['Marrakech', 'Marrakesh', 'Marrakech', 'Marrakesch', 'Marraquexe', 'Marrakech', 'Marrakesh', 'Marrákes'],
                ['x' => 207, 'y' => 16, 'w' => 160, 'h' => 22, 'align' => 'right', 'fontSize' => 18] + self::ON_PHOTO,
                ['x' => 16, 'y' => 18, 'w' => 160, 'h' => 22, 'fontSize' => 18] + self::ON_PHOTO),
            self::text('Titre', $title,
                ['x' => 167, 'y' => 47, 'w' => 200, 'h' => 100, 'align' => 'right', 'fontSize' => 30, 'lineHeight' => 30] + self::ON_PHOTO,
                ['x' => 16, 'y' => 46, 'w' => 165, 'h' => 66, 'fontSize' => 18, 'lineHeight' => 21] + self::ON_PHOTO),
        ]);
    }

    /**
     * @return Slide
     */
    private static function countryLiving(string $country): array
    {
        $ink = ['color' => self::INK];
        $ma = 'ma' === $country;
        [$kicker, $title] = $ma ? [
            [
                'Plaisir d’une maison à la', 'The joy of a home in the', 'El placer de una casa en el', 'Freude am Haus auf dem',
                'O prazer de uma casa no', 'Il piacere di una casa in', 'Genieten van een huis op het', 'Egy ház öröme',
            ],
            ['campagne', 'countryside', 'campo', 'Land', 'campo', 'campagna', 'platteland', 'vidéken'],
        ] : [
            ['Des maisons à la', 'Houses in the', 'Casas en el', 'Häuser auf dem', 'Casas no', 'Case in', 'Huizen op het', 'Házak'],
            ['Campagne', 'Countryside', 'Campo', 'Land', 'Campo', 'Campagna', 'Platteland', 'Vidéken'],
        ];

        // Même illustration pour les deux pays.
        return self::slide($country, HomeSlide::ROW_BOTTOM, 'Maisons à la campagne', 'country_living', '#bde7c5', 'fr-campagne', [
            self::text('Pays', self::countryName($country),
                ['x' => 16, 'y' => 16, 'w' => 220, 'h' => 22, 'fontSize' => 18] + $ink,
                ['x' => 16, 'y' => 18, 'w' => 160, 'h' => 22, 'fontSize' => 18] + $ink),
            self::text('Accroche', $kicker,
                ['x' => 16, 'y' => 46, 'w' => $ma ? 265 : 220, 'h' => 22, 'fontSize' => 18] + $ink,
                ['x' => 16, 'y' => 48, 'w' => 160, 'h' => $ma ? 42 : 22, 'fontSize' => 18] + ($ma ? ['valign' => 'bottom'] : []) + $ink),
            self::text('Titre', $title,
                ['x' => 16, 'y' => 66, 'w' => $ma ? 265 : 245, 'h' => 48, 'fontSize' => $ma ? 42 : 40, 'lineHeight' => 48] + $ink,
                $ma
                    ? ['x' => 16, 'y' => 90, 'w' => 160, 'h' => 21, 'fontSize' => 18] + $ink
                    : ['x' => 16, 'y' => 68, 'w' => 168, 'h' => 34, 'fontSize' => 26, 'lineHeight' => 34] + $ink),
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
