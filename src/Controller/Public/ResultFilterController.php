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

namespace App\Controller\Public;

use App\Entity\CategoryBien;
use App\Entity\CategoryBienTransaction;
use App\Entity\CategoryBienTransactionTranslation;
use App\Entity\CategoryBienTranslation;
use App\Routing\PublicRoute;
use App\Service\FooterCitiesProvider;
use App\Service\Intl\UrlCountryResolver;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Liens « type de bien × transaction » du footer.
 *
 * Exemple : /fr-fr/properties/france/louer/appartement.
 * Le pays est celui du footer, nommé dans la langue du site.
 *
 * Les critères et les filtres de la modale (transaction, type de bien, pays)
 * sont enregistrés en session sous un searchToken, puis l'utilisateur est
 * redirigé vers la recherche publique au format habituel :
 * /fr-fr/search/{searchToken}?view=list
 *
 * SearchController::results() applique ces filtres et pré-remplit la modale,
 * comme pour une recherche lancée depuis la modale.
 */
final class ResultFilterController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FooterCitiesProvider $footerCitiesProvider,
    ) {
    }

    #[Route(
        path: PublicRoute::PREFIX.'/properties/{countrySlug}/{transactionSlug}/{categorySlug}',
        name: 'app_public_search_type',
        requirements: [
            ...PublicRoute::REQUIREMENTS,
            'countrySlug' => '[a-z0-9-]+',
            'transactionSlug' => '[a-z0-9-]+',
            'categorySlug' => '[a-z0-9-]+',
        ],
        methods: ['GET']
    )]
    public function index(Request $request, string $countrySlug, string $transactionSlug, string $categorySlug): RedirectResponse
    {
        $locale = $request->getLocale();

        $transaction = $this->findTransactionBySlug($transactionSlug, $locale);
        $category = $this->findCategoryBySlug($categorySlug, $locale);
        $countryCode = $this->findCountryCodeBySlug($countrySlug, $locale);

        if (null === $transaction || null === $category || null === $countryCode) {
            throw $this->createNotFoundException('Ce type de bien est introuvable.');
        }

        $countryName = Countries::getName($countryCode, $locale);

        /*
         * Critères de recherche au même format que SearchController::buildCriteriaFromFilter(),
         * localisés sur le pays de l'URL, complétés par les filtres de la modale.
         */
        $criteria = [
            'transactionTypeId' => $transaction->getId(),
            'filter' => null,
            'selectedValue' => null,
            'ville' => null,
            'cp' => null,
            'pays' => $countryName,
            'selectedCountryCode' => $countryCode,
            'selectedRegionName' => null,
            'selectedLatitude' => null,
            'selectedLongitude' => null,
            'selectedFullAddress' => null,
            'selectedMapboxId' => null,
            'selectedFeatureType' => null,
            'selectedCityName' => null,
            'selectedPostalCode' => null,
            'selectedCountryName' => $countryName,
            'selectedLocale' => null,
            'selectedLocationJson' => null,

            // Pays de l'URL au lancement de la recherche (cf. SearchController::localizeSessionModalFilterCountry()).
            'urlCountry' => mb_strtoupper((string) $request->attributes->get(UrlCountryResolver::ROUTE_PARAM, '')),

            /*
             * Filtres de la modale correspondant au lien : transaction + type de bien + pays.
             * Le pays est passé en français et en anglais (noms stockés sur les annonces).
             */
            'modalFilter' => [
                'natureDeLaPropriete' => (string) $transaction->getId(),
                'typeDePropriete' => [(string) $category->getId()],
                'pays' => array_values(array_unique([
                    $countryName,
                    Countries::getName($countryCode, 'fr'),
                    Countries::getName($countryCode, 'en'),
                ])),
            ],
        ];

        $searchToken = bin2hex(random_bytes(16));

        $request->getSession()->set('property_search_'.$searchToken, $criteria);

        return $this->redirectToRoute('app_public_search_results', [
            'searchToken' => $searchToken,
            'view' => 'list',
        ]);
    }

    /**
     * Liens de recherche de la navbar (Acheter / Louer) : pays de l'URL
     * + transaction et/ou types de bien optionnels.
     *
     * Exemple : /fr-fr/properties?transaction=acheter&types=appartement,maison
     * → /fr-fr/search/{searchToken}?view=list, pays France pré-sélectionné.
     * Transaction et types sont désignés par leur slug (français de préférence).
     */
    #[Route(
        path: PublicRoute::PREFIX.'/properties',
        name: 'app_public_search_navbar',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    public function navbar(Request $request): RedirectResponse
    {
        $locale = $request->getLocale();
        $countryCode = mb_strtoupper((string) $request->attributes->get(UrlCountryResolver::ROUTE_PARAM, ''));

        if (!Countries::exists($countryCode)) {
            throw $this->createNotFoundException('Ce pays est introuvable.');
        }

        $transaction = null;
        $transactionSlug = mb_trim((string) $request->query->get('transaction', ''));

        if ('' !== $transactionSlug) {
            $transaction = $this->findTransactionBySlug($transactionSlug, 'fr');

            if (null === $transaction) {
                throw $this->createNotFoundException('Cette transaction est introuvable.');
            }
        }

        $categoryIds = [];
        $typeSlugs = array_filter(array_map('trim', explode(',', (string) $request->query->get('types', ''))));

        foreach ($typeSlugs as $typeSlug) {
            $category = $this->findCategoryBySlug($typeSlug, 'fr');

            if (null === $category) {
                throw $this->createNotFoundException('Ce type de bien est introuvable.');
            }

            $categoryIds[] = (string) $category->getId();
        }

        $countryName = Countries::getName($countryCode, $locale);

        $modalFilter = [
            'pays' => array_values(array_unique([
                $countryName,
                Countries::getName($countryCode, 'fr'),
                Countries::getName($countryCode, 'en'),
            ])),
        ];

        if (null !== $transaction) {
            $modalFilter['natureDeLaPropriete'] = (string) $transaction->getId();
        }

        if ([] !== $categoryIds) {
            $modalFilter['typeDePropriete'] = array_values(array_unique($categoryIds));
        }

        // Même format que index() (liens « type de bien × transaction » du footer).
        $criteria = [
            'transactionTypeId' => $transaction?->getId(),
            'filter' => null,
            'selectedValue' => null,
            'ville' => null,
            'cp' => null,
            'pays' => $countryName,
            'selectedCountryCode' => $countryCode,
            'selectedRegionName' => null,
            'selectedLatitude' => null,
            'selectedLongitude' => null,
            'selectedFullAddress' => null,
            'selectedMapboxId' => null,
            'selectedFeatureType' => null,
            'selectedCityName' => null,
            'selectedPostalCode' => null,
            'selectedCountryName' => $countryName,
            'selectedLocale' => null,
            'selectedLocationJson' => null,
            'urlCountry' => $countryCode,
            'modalFilter' => $modalFilter,
        ];

        $searchToken = bin2hex(random_bytes(16));

        $request->getSession()->set('property_search_'.$searchToken, $criteria);

        return $this->redirectToRoute('app_public_search_results', [
            'searchToken' => $searchToken,
            'view' => 'list',
        ]);
    }

    /**
     * Liens « Par localité » du footer : ville + pays.
     *
     * Exemple : /it-fr/properties/italie/genes → /it-fr/search/{searchToken}?view=list,
     * avec la ville et le pays pré-remplis dans la barre de recherche et la modale.
     */
    #[Route(
        path: PublicRoute::PREFIX.'/properties/{countrySlug}/{citySlug}',
        name: 'app_public_search_city',
        requirements: [
            ...PublicRoute::REQUIREMENTS,
            'countrySlug' => '[a-z0-9-]+',
            'citySlug' => '[a-z0-9-]+',
        ],
        methods: ['GET']
    )]
    public function city(Request $request, string $countrySlug, string $citySlug): RedirectResponse
    {
        $locale = $request->getLocale();

        $countryCode = $this->findCountryCodeBySlug($countrySlug, $locale);
        $cityNames = null !== $countryCode
            ? $this->footerCitiesProvider->findCityNames($countryCode, $citySlug)
            : null;

        if (null === $countryCode || null === $cityNames) {
            throw $this->createNotFoundException('Cette ville est introuvable.');
        }

        $countryName = Countries::getName($countryCode, $locale);

        // Nom affiché : langue de la page → anglais → nom local.
        $cityName = $cityNames[$locale] ?? $cityNames['en'] ?? $cityNames['default'];

        $criteria = [
            'transactionTypeId' => null,
            'filter' => $cityName.', '.$countryName,
            'selectedValue' => $cityName,
            'ville' => $cityName,
            'cp' => null,
            'pays' => $countryName,
            'selectedCountryCode' => $countryCode,
            'selectedRegionName' => null,
            'selectedLatitude' => null,
            'selectedLongitude' => null,
            'selectedFullAddress' => null,
            'selectedMapboxId' => null,
            'selectedFeatureType' => 'place',
            'selectedCityName' => $cityName,
            'selectedPostalCode' => null,
            'selectedCountryName' => $countryName,
            'selectedLocale' => null,
            'selectedLocationJson' => null,

            // Pays de l'URL au lancement de la recherche (cf. SearchController::localizeSessionModalFilterCountry()).
            'urlCountry' => mb_strtoupper((string) $request->attributes->get(UrlCountryResolver::ROUTE_PARAM, '')),

            /*
             * Filtres de la modale : pays + ville, sous tous leurs noms connus
             * (la ville d'une annonce peut être saisie dans une autre langue :
             * Marrakech / Marrakesh / Marrakesch…).
             */
            'modalFilter' => [
                'pays' => array_values(array_unique([
                    $countryName,
                    Countries::getName($countryCode, 'fr'),
                    Countries::getName($countryCode, 'en'),
                ])),
                'ville' => array_values(array_unique(array_map('strval', $cityNames))),
            ],
        ];

        $searchToken = bin2hex(random_bytes(16));

        $request->getSession()->set('property_search_'.$searchToken, $criteria);

        return $this->redirectToRoute('app_public_search_results', [
            'searchToken' => $searchToken,
            'view' => 'list',
        ]);
    }

    /**
     * Cherche la transaction par slug dans la locale courante, puis dans n'importe quelle locale.
     */
    private function findTransactionBySlug(string $slug, string $locale): ?CategoryBienTransaction
    {
        $repository = $this->entityManager->getRepository(CategoryBienTransactionTranslation::class);

        $translation = $repository->findOneBy(['slug' => $slug, 'locale' => $locale])
            ?? $repository->findOneBy(['slug' => $slug]);

        $transaction = $translation?->getTranslatable();

        return $transaction instanceof CategoryBienTransaction ? $transaction : null;
    }

    /**
     * Code ISO du pays dont le nom slugifié correspond, dans la locale courante puis en français / anglais.
     */
    private function findCountryCodeBySlug(string $slug, string $locale): ?string
    {
        $slugger = new AsciiSlugger();

        foreach (array_unique([$locale, 'fr', 'en']) as $countryLocale) {
            foreach (Countries::getNames($countryLocale) as $code => $name) {
                if ($slugger->slug($name)->lower()->toString() === $slug) {
                    return $code;
                }
            }
        }

        return null;
    }

    /**
     * Cherche le type de bien par slug dans la locale courante, puis dans n'importe quelle locale.
     */
    private function findCategoryBySlug(string $slug, string $locale): ?CategoryBien
    {
        $repository = $this->entityManager->getRepository(CategoryBienTranslation::class);

        $translation = $repository->findOneBy(['slug' => $slug, 'locale' => $locale])
            ?? $repository->findOneBy(['slug' => $slug]);

        $category = $translation?->getTranslatable();

        return $category instanceof CategoryBien ? $category : null;
    }
}
