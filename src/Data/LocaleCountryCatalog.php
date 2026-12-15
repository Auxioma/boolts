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

/**
 * Pays francophones et anglophones du sélecteur de la homepage
 * (code ISO 3166-1 alpha-2 => locale du site : "fr" => /fr, "en" => /).
 */
final class LocaleCountryCatalog
{
    /**
     * @var array<string, string>
     */
    public const COUNTRIES = [
        // Francophones
        'FR' => 'fr', 'BE' => 'fr', 'CH' => 'fr', 'LU' => 'fr', 'MC' => 'fr',
        'GP' => 'fr', 'MQ' => 'fr', 'GF' => 'fr', 'RE' => 'fr', 'YT' => 'fr',
        'PM' => 'fr', 'BL' => 'fr', 'MF' => 'fr', 'NC' => 'fr', 'PF' => 'fr', 'WF' => 'fr',
        'BJ' => 'fr', 'BF' => 'fr', 'CF' => 'fr', 'KM' => 'fr', 'CG' => 'fr', 'CD' => 'fr',
        'CI' => 'fr', 'DJ' => 'fr', 'GQ' => 'fr', 'GA' => 'fr', 'GN' => 'fr', 'HT' => 'fr',
        'MG' => 'fr', 'ML' => 'fr', 'NE' => 'fr', 'SN' => 'fr', 'TD' => 'fr', 'TG' => 'fr',
        'CM' => 'fr', 'BI' => 'fr', 'MA' => 'fr', 'DZ' => 'fr', 'TN' => 'fr', 'LB' => 'fr',
        'MU' => 'fr', 'VU' => 'fr',

        // Anglophones
        'US' => 'en', 'GB' => 'en', 'IE' => 'en', 'CA' => 'en', 'AU' => 'en', 'NZ' => 'en',
        'MT' => 'en', 'ZA' => 'en', 'NG' => 'en', 'GH' => 'en', 'KE' => 'en', 'UG' => 'en',
        'TZ' => 'en', 'ZM' => 'en', 'ZW' => 'en', 'BW' => 'en', 'NA' => 'en', 'MW' => 'en',
        'SL' => 'en', 'LR' => 'en', 'GM' => 'en', 'SS' => 'en', 'LS' => 'en', 'SZ' => 'en',
        'RW' => 'en', 'SC' => 'en',
        'IN' => 'en', 'PK' => 'en', 'PH' => 'en', 'SG' => 'en',
        'JM' => 'en', 'BS' => 'en', 'BB' => 'en', 'TT' => 'en', 'BZ' => 'en', 'GY' => 'en',
        'AG' => 'en', 'DM' => 'en', 'GD' => 'en', 'KN' => 'en', 'LC' => 'en', 'VC' => 'en',
        'FJ' => 'en', 'PG' => 'en', 'SB' => 'en', 'KI' => 'en', 'TV' => 'en', 'NR' => 'en',
        'PW' => 'en', 'MH' => 'en', 'FM' => 'en', 'WS' => 'en', 'TO' => 'en',
    ];

    /**
     * Pays bilingues : la région (code ISO 3166-2 sans le préfixe pays,
     * ex. "QC") prime sur la langue du pays.
     *
     * @var array<string, array<string, string>>
     */
    public const REGIONS = [
        // Canada : Québec francophone, Nouveau-Brunswick bilingue (fr), reste anglophone.
        'CA' => ['QC' => 'fr', 'NB' => 'fr'],
        // Cameroun : Nord-Ouest et Sud-Ouest anglophones, reste francophone.
        'CM' => ['NW' => 'en', 'SW' => 'en'],
    ];

    /**
     * Pays dont la langue principale est une autre langue du site, pour le
     * changement de pays (siteLocaleFor). Liste fixe : ne dépend pas de
     * \Locale::addLikelySubtags (PHP >= 8.4 / ICU), absente sur certains serveurs.
     *
     * @var array<string, string>
     */
    public const SITE_LANGUAGE_COUNTRIES = [
        // Allemand
        'DE' => 'de', 'AT' => 'de', 'LI' => 'de',
        // Espagnol
        'ES' => 'es', 'MX' => 'es', 'AR' => 'es', 'CO' => 'es', 'CL' => 'es', 'PE' => 'es',
        'VE' => 'es', 'EC' => 'es', 'GT' => 'es', 'CU' => 'es', 'BO' => 'es', 'DO' => 'es',
        'HN' => 'es', 'SV' => 'es', 'NI' => 'es', 'CR' => 'es', 'PA' => 'es',
        'UY' => 'es', 'PR' => 'es',
        // Italien
        'IT' => 'it', 'SM' => 'it', 'VA' => 'it',
        // Portugais
        'PT' => 'pt', 'BR' => 'pt', 'AO' => 'pt', 'MZ' => 'pt', 'CV' => 'pt', 'GW' => 'pt',
        'ST' => 'pt', 'TL' => 'pt',
        // Néerlandais
        'NL' => 'nl', 'SR' => 'nl', 'AW' => 'nl',
        // Hongrois
        'HU' => 'hu',
    ];

    /**
     * Locale du site ("fr" ou "en") pour un pays et, si connue, sa région ;
     * null si le pays n'est ni francophone ni anglophone.
     */
    public static function localeFor(?string $countryCode, ?string $regionCode = null): ?string
    {
        $country = mb_strtoupper(mb_trim((string) $countryCode));

        if (!isset(self::COUNTRIES[$country])) {
            return null;
        }

        $region = mb_strtoupper(mb_trim((string) $regionCode));

        if (str_contains($region, '-')) {
            $region = mb_substr($region, mb_strrpos($region, '-') + 1);
        }

        return self::REGIONS[$country][$region] ?? self::COUNTRIES[$country];
    }

    /**
     * Langue du site à afficher quand le visiteur choisit un pays dans la modale :
     *  1. pays francophone / anglophone du catalogue (ex. CH => "fr", BE => "fr") ;
     *  2. sinon pays de SITE_LANGUAGE_COUNTRIES (ex. DE => "de", HU => "hu") ;
     *  3. sinon langue principale du pays selon ICU (PHP >= 8.4), si elle fait
     *     partie des langues du site ($supported) ;
     *  4. sinon null (le visiteur garde sa langue actuelle).
     *
     * @param list<string> $supported
     */
    public static function siteLocaleFor(?string $countryCode, array $supported): ?string
    {
        if (null !== $locale = self::localeFor($countryCode)) {
            return $locale;
        }

        $country = mb_strtoupper(mb_trim((string) $countryCode));

        if (isset(self::SITE_LANGUAGE_COUNTRIES[$country])) {
            $language = self::SITE_LANGUAGE_COUNTRIES[$country];

            return \in_array($language, $supported, true) ? $language : null;
        }

        if (1 !== preg_match('/^[A-Z]{2}$/', $country) || !method_exists(\Locale::class, 'addLikelySubtags')) {
            return null;
        }

        $language = \Locale::getPrimaryLanguage((string) \Locale::addLikelySubtags('und_'.$country));

        return \in_array($language, $supported, true) ? $language : null;
    }
}
