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

use App\Controller\Traits\TranslatesMessages;
use App\Entity\CategoryBien;
use App\Entity\CategoryBienTransaction;
use App\Entity\Filter\ModalFilter;
use App\Entity\Search\PropertySearchSession;
use App\Entity\SearchBar\FilterCityCountry;
use App\Form\Filter\ModalFilterType;
use App\Form\SearchBar\FilterCityCountryType;
use App\Repository\PropertyRepository;
use App\Routing\PublicRoute;
use App\Service\Intl\UrlCountryResolver;
use App\Service\Intl\VisitorCurrencyResolver;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Uid\Uuid;

/**
 * HTTP controller for module Public / SearchController.
 *
 * Centralizes actions exposed by the routes declared in this class.
 */
final class SearchController extends AbstractController
{
    use TranslatesMessages;

    /**
     * Handles the __construct controller action.
     */
    public function __construct(
        #[Autowire('%env(MAPBOX_PUBLIC_TOKEN)%')]
        private readonly string $mapboxPublicToken,

        #[Autowire('%env(MAPBOX_PUBLIC_TOKEN_CARD)%')]
        private readonly string $mapboxPublicTokenCard,

        private readonly PropertyRepository $propertyRepository,
        private readonly PaginatorInterface $paginator,
        private readonly EntityManagerInterface $entityManager,
        private readonly VisitorCurrencyResolver $visitorCurrencyResolver,
    ) {
    }

    #[Route(
        path: PublicRoute::PREFIX.'/public/search',
        name: 'app_public_search',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['POST']
    )]
    /**
     * Handles the index controller action.
     */
    public function index(Request $request): Response
    {
        $filter = new FilterCityCountry();

        $form = $this->createForm(
            FilterCityCountryType::class,
            $filter,
            [
                'action' => $this->generateUrl('app_public_search'),
                'method' => 'POST',
            ]
        );

        $form->handleRequest($request);

        $transactionType = $filter->getTransactionType();

        $criteria = $this->buildCriteriaFromFilter($filter);

        $ville = $criteria['ville'];
        $cp = $criteria['cp'];
        $pays = $criteria['pays'];

        if (null === $transactionType || null === $pays) {
            $this->addFlash(
                'warning',
                $this->t('search.flash.select_type_country')
            );

            return $this->redirectToRoute('app_home');
        }

        /*
         * Création d’un token temporaire permettant de retrouver
         * les critères de recherche dans la session.
         */
        $searchToken = bin2hex(random_bytes(16));

        $request->getSession()->set(
            'property_search_'.$searchToken,
            $criteria
        );

        /*
         * Enregistrement de la recherche en base de données.
         */
        $sessionRecherche = new PropertySearchSession();

        $sessionRecherche->setUuid(Uuid::v7());
        $sessionRecherche->setTransactionTypeId(
            $transactionType->getId()
        );
        $sessionRecherche->setVille($ville);
        $sessionRecherche->setCp($cp);
        $sessionRecherche->setPays($pays);

        $sessionRecherche->setFilters([
            'uuid' => $sessionRecherche
                ->getUuid()
                ->toRfc4122(),

            'transactionTypeId' => $transactionType->getId(),
            'transactionType' => $transactionType->getName(),

            'filter' => $criteria['filter'],
            'selectedValue' => $criteria['selectedValue'],

            'ville' => $ville,
            'cp' => $cp,
            'pays' => $pays,

            'selectedCountryCode' => $criteria[
            'selectedCountryCode'
            ],

            'selectedRegionName' => $criteria[
            'selectedRegionName'
            ],

            'selectedLatitude' => $criteria[
            'selectedLatitude'
            ],

            'selectedLongitude' => $criteria[
            'selectedLongitude'
            ],

            'selectedFullAddress' => $criteria[
            'selectedFullAddress'
            ],

            'selectedMapboxId' => $criteria[
            'selectedMapboxId'
            ],

            'selectedFeatureType' => $criteria[
            'selectedFeatureType'
            ],

            'selectedCityName' => $criteria['selectedCityName'],
            'selectedPostalCode' => $criteria['selectedPostalCode'],
            'selectedCountryName' => $criteria['selectedCountryName'],
            'selectedLocale' => $criteria['selectedLocale'],
            'selectedLocationJson' => $criteria['selectedLocationJson'],
        ]);

        $this->entityManager->persist($sessionRecherche);
        $this->entityManager->flush();

        /*
         * IMPORTANT :
         * La première vue affichée après la recherche est maintenant
         * obligatoirement la vue "list".
         */
        $response = $this->redirectToRoute(
            'app_public_search_results',
            [
                'searchToken' => $searchToken,
                'view' => 'list',
            ]
        );

        $response->headers->setCookie(
            Cookie::create('property_search_token')
                ->withValue(
                    $sessionRecherche
                        ->getUuid()
                        ->toRfc4122()
                )
                ->withExpires(
                    new \DateTimeImmutable('+30 days')
                )
                ->withPath('/')
                ->withSecure($request->isSecure())
                ->withHttpOnly(true)
                ->withSameSite(Cookie::SAMESITE_LAX)
        );

        return $response;
    }

    #[Route(
        path: PublicRoute::PREFIX.'/search/{searchToken}',
        name: 'app_public_search_results',
        requirements: [...PublicRoute::REQUIREMENTS, 'searchToken' => '[0-9a-f]{32}'],
        methods: ['GET']
    )]
    /**
     * Handles the results controller action.
     */
    public function results(
        Request $request,
        string $searchToken,
    ): Response {
        $locale = $request->getLocale();

        /*
         * La vue par défaut est également "list" lorsqu’aucun
         * paramètre view n’est présent dans l’URL.
         */
        $view = $request->query->get('view', 'list');

        /*
         * Sécurité : seules les valeurs list et map sont autorisées.
         */
        if (!\in_array($view, ['list', 'map'], true)) {
            $view = 'list';
        }

        $criteria = $request
            ->getSession()
            ->get('property_search_'.$searchToken);

        if (null === $criteria) {
            throw $this->createNotFoundException('Cette recherche est introuvable ou expirée.');
        }

        $criteria = $this->localizeSessionModalFilterCountry($request, $searchToken, $criteria);

        /*
         * Tri (mêmes options que la page agence) : liste blanche.
         */
        $sort = (string) $request->query->get('sort', 'p.createdAt');
        $direction = mb_strtolower((string) $request->query->get('direction', 'desc'));

        if (!\in_array($sort, ['p.createdAt', 'p.views', PropertyRepository::SORT_PRICE, PropertyRepository::SORT_SURFACE], true)) {
            $sort = 'p.createdAt';
        }

        if (!\in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        $filter = $this->buildFilterFromCriteria($criteria);

        $form = $this->createForm(
            FilterCityCountryType::class,
            $filter,
            [
                'action' => $this->generateUrl(
                    'app_public_search'
                ),
                'method' => 'POST',
            ]
        );

        $filtreModal = new ModalFilter();

        /*
         * Transaction choisie sur la home (Acheter / Louer) pré-cochée
         * dans la modale. Si modal_filter est présent dans l'URL,
         * handleRequest() écrase cette valeur par celle soumise.
         */
        $filtreModal->setNatureDeLaPropriete(
            $filter->getTransactionType()
        );

        /*
         * Filtres enregistrés avec la recherche (liens du footer) :
         * types de bien pré-cochés dans la modale tant que l'URL ne contient pas
         * modal_filter.
         */
        $sessionModalFilter = $this->getSessionModalFilter($criteria);

        if ([] !== $sessionModalFilter && !$request->query->has('modal_filter')) {
            $filtreModal->setTypeDePropriete(
                $this->entityManager
                    ->getRepository(CategoryBien::class)
                    ->findBy(['id' => array_map('intval', (array) ($sessionModalFilter['typeDePropriete'] ?? []))])
            );
        }

        /*
         * Préremplissage de la localisation de la modale
         * avec les données de la recherche principale.
         *
         * Lorsque modal_filter existe déjà dans l’URL,
         * les valeurs saisies dans la modale sont prioritaires.
         */
        $locationPrefill = $request
            ->query
            ->has('modal_filter')
            ? null
            : $this->buildModalLocationPrefill(
                $criteria
            );

        $formModal = $this->createForm(
            ModalFilterType::class,
            $filtreModal,
            [
                'location_prefill' => $locationPrefill,

                'action' => $this->generateUrl(
                    'app_public_search_results',
                    [
                        'searchToken' => $searchToken,
                        'view' => $view,
                    ]
                ),

                'method' => 'GET',
            ]
        );

        $formModal->handleRequest($request);

        $mapBounds = $this->getValidMapBoundsFromRequest(
            $request
        );

        $modalFilter = $request
            ->query
            ->has('modal_filter')
            ? $request
                ->query
                ->all('modal_filter')
            : [];

        /*
         * Recherche avec les filtres de la modale : ceux de l'URL,
         * sinon ceux enregistrés avec la recherche.
         */
        $filters = $request->query->has('modal_filter')
            ? $this->extractFormFilters($request)
            : $sessionModalFilter;

        if ([] !== $filters) {
            $properties = $this
                ->propertyRepository
                ->findForPublicSearch(
                    $filters,
                    $locale,
                    $sort,
                    mb_strtoupper($direction),
                    $this->visitorCurrencyResolver->resolve()
                );

            /*
             * Les limites de carte ne sont appliquées
             * que lorsque la vue active est map.
             */
            if ('map' === $view && null !== $mapBounds) {
                $properties = $this
                    ->filterPropertiesByMapBounds(
                        $properties,
                        $mapBounds
                    );
            }

            $paginationTarget = $properties;
        } else {
            /*
             * Recherche limitée aux coordonnées visibles
             * uniquement lorsque la vue carte est active.
             */
            if ('map' === $view && null !== $mapBounds) {
                $paginationTarget = $this
                    ->propertyRepository
                    ->findBySearchAndMapBoundsQueryBuilder(
                        $criteria['transactionTypeId'],
                        $criteria['ville'],
                        $criteria['cp'],
                        $criteria['pays'],
                        $locale,
                        $mapBounds['north'],
                        $mapBounds['south'],
                        $mapBounds['east'],
                        $mapBounds['west'],
                        $criteria['selectedCountryCode'] ?? null,
                        $sort,
                        mb_strtoupper($direction),
                        $this->visitorCurrencyResolver->resolve()
                    );
            } else {
                /*
                 * Recherche classique pour la vue liste.
                 */
                $paginationTarget = $this
                    ->propertyRepository
                    ->findBySearchQueryBuilder(
                        $criteria['transactionTypeId'],
                        $criteria['ville'],
                        $criteria['cp'],
                        $criteria['pays'],
                        $locale,
                        $criteria['selectedCountryCode'] ?? null,
                        $sort,
                        mb_strtoupper($direction),
                        $this->visitorCurrencyResolver->resolve()
                    );
            }
        }

        /*
         * Pagination principale.
         */
        $search = $this->paginator->paginate(
            $paginationTarget,
            max(
                1,
                $request->query->getInt('page', 1)
            ),
            9,
            [
                /* Le tri est géré par le repository : Knp ne doit pas lire sort/direction */
                'sortFieldParameterName' => '_sort',
                'sortDirectionParameterName' => '_direction',
            ]
        );

        return $this->render(
            'public/search/index.html.twig',
            [
                'form' => $form->createView(),

                'formModal' => $formModal->createView(),

                'search' => $search,

                'criteria' => $criteria,

                'searchToken' => $searchToken,

                /*
                 * On transmet toujours la vue contrôlée.
                 */
                'view' => $view,

                'mapBounds' => $mapBounds,

                'mapboxPublicToken' => $this
                    ->mapboxPublicToken,

                'mapboxPublicTokenCard' => $this
                    ->mapboxPublicTokenCard,

                'totalResults' => $search
                    ->getTotalItemCount(),

                'favoritePropertyIds' => [],

                'modal_filter' => $modalFilter,
            ]
        );
    }

    #[Route(
        path: PublicRoute::PREFIX.'/public/search/resume',
        name: 'app_public_search_resume',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    /**
     * Reprend la dernière recherche mémorisée dans le cookie
     * "property_search_token" et redirige vers la page de résultats.
     */
    public function resume(Request $request): Response
    {
        $token = $request->cookies->get('property_search_token');

        if (null === $token || !Uuid::isValid($token)) {
            return $this->redirectToRoute('app_home');
        }

        $sessionRecherche = $this->entityManager
            ->getRepository(PropertySearchSession::class)
            ->findOneBy([
                'uuid' => Uuid::fromString($token),
            ]);

        /*
         * Recherche introuvable ou expirée : on oublie le cookie
         * et on renvoie l'utilisateur sur l'accueil.
         */
        if (
            !$sessionRecherche instanceof PropertySearchSession
            || $sessionRecherche->isExpired()
        ) {
            $response = $this->redirectToRoute('app_home');

            $response->headers->clearCookie(
                'property_search_token',
                '/',
                null,
                $request->isSecure(),
                true,
                Cookie::SAMESITE_LAX
            );

            return $response;
        }

        /*
         * Reconstruction des critères à partir des filtres stockés
         * en base, avec repli sur les colonnes principales.
         */
        $criteria = $sessionRecherche->getFilters() ?? [];

        $criteria['transactionTypeId'] ??= $sessionRecherche->getTransactionTypeId();
        $criteria['ville'] ??= $sessionRecherche->getVille();
        $criteria['cp'] ??= $sessionRecherche->getCp();
        $criteria['pays'] ??= $sessionRecherche->getPays();

        /*
         * Nouveau token temporaire de session, comme pour une
         * recherche classique effectuée depuis le formulaire.
         */
        $searchToken = bin2hex(random_bytes(16));

        $request->getSession()->set(
            'property_search_'.$searchToken,
            $criteria
        );

        /*
         * Prolongation de la durée de vie de la recherche mémorisée.
         */
        $sessionRecherche->refreshUpdatedAt();
        $sessionRecherche->setExpiresAt(
            new \DateTimeImmutable('+30 days')
        );

        $this->entityManager->flush();

        $response = $this->redirectToRoute(
            'app_public_search_results',
            [
                'searchToken' => $searchToken,
                'view' => 'list',
            ]
        );

        $response->headers->setCookie(
            Cookie::create('property_search_token')
                ->withValue($token)
                ->withExpires(
                    new \DateTimeImmutable('+30 days')
                )
                ->withPath('/')
                ->withSecure($request->isSecure())
                ->withHttpOnly(true)
                ->withSameSite(Cookie::SAMESITE_LAX)
        );

        return $response;
    }

    #[Route(
        path: PublicRoute::PREFIX.'/public/search/forget',
        name: 'app_public_search_forget',
        requirements: PublicRoute::REQUIREMENTS,
        methods: ['GET']
    )]
    /**
     * Supprime le cookie "property_search_token" (bouton "Annuler")
     * puis redirige vers l'accueil.
     */
    public function forget(Request $request): Response
    {
        $response = $this->redirectToRoute('app_home');

        $response->headers->clearCookie(
            'property_search_token',
            '/',
            null,
            $request->isSecure(),
            true,
            Cookie::SAMESITE_LAX
        );

        return $response;
    }

    #[Route(
        path: PublicRoute::PREFIX.'/public/search/{searchToken}/map-bounds',
        name: 'app_public_search_map_bounds',
        requirements: [...PublicRoute::REQUIREMENTS, 'searchToken' => '[0-9a-f]{32}'],
        methods: ['GET']
    )]
    /**
     * Handles the mapBounds controller action.
     */
    public function mapBounds(
        Request $request,
        string $searchToken,
    ): JsonResponse {
        $criteria = $request
            ->getSession()
            ->get('property_search_'.$searchToken);

        if (null === $criteria) {
            return $this->json(
                [
                    'success' => false,

                    'message' => $this->t('search.error.not_found'),
                ],
                Response::HTTP_NOT_FOUND
            );
        }

        $criteria = $this->localizeSessionModalFilterCountry($request, $searchToken, $criteria);

        $mapBounds = $this->getValidMapBoundsFromRequest(
            $request
        );

        if (null === $mapBounds) {
            return $this->json(
                [
                    'success' => false,

                    'message' => $this->t('search.error.invalid_bounds'),
                ],
                Response::HTTP_BAD_REQUEST
            );
        }

        $north = $mapBounds['north'];
        $south = $mapBounds['south'];
        $east = $mapBounds['east'];
        $west = $mapBounds['west'];

        $page = max(
            1,
            $request->query->getInt('page', 1)
        );

        $locale = $request->getLocale();

        $modalFilter = $request
            ->query
            ->has('modal_filter')
            ? $request
                ->query
                ->all('modal_filter')
            : [];

        /*
         * Recherche filtrée depuis la modale (URL), sinon avec les
         * filtres enregistrés avec la recherche.
         */
        $filters = $request->query->has('modal_filter')
            ? $this->extractFormFilters($request)
            : $this->getSessionModalFilter($criteria);

        if ([] !== $filters) {
            $properties = $this
                ->propertyRepository
                ->findForPublicSearch(
                    $filters,
                    $locale
                );

            $paginationTarget = $this
                ->filterPropertiesByMapBounds(
                    $properties,
                    $mapBounds
                );
        } else {
            $paginationTarget = $this
                ->propertyRepository
                ->findBySearchAndMapBoundsQueryBuilder(
                    $criteria['transactionTypeId'],
                    $criteria['ville'],
                    $criteria['cp'],
                    $criteria['pays'],
                    $locale,
                    $north,
                    $south,
                    $east,
                    $west,
                    $criteria['selectedCountryCode'] ?? null
                );
        }

        $search = $this->paginator->paginate(
            $paginationTarget,
            $page,
            12
        );

        return $this->json([
            'success' => true,

            'total' => $search->getTotalItemCount(),

            'page' => $page,

            'html' => $this->renderView(
                'public/search/_cards.html.twig',
                [
                    'search' => $search,

                    'favoritePropertyIds' => [],
                ]
            ),

            'pagination' => $this->renderView(
                'public/search/_pagination.html.twig',
                [
                    'search' => $search,

                    'searchToken' => $searchToken,

                    /*
                     * Cette route est exclusivement utilisée
                     * par la vue carte.
                     */
                    'currentView' => 'map',

                    'mapBounds' => $mapBounds,

                    'modal_filter' => $modalFilter,
                ]
            ),
        ]);
    }

    /**
     * Construit les critères de recherche à partir
     * du formulaire principal.
     *
     * @return array<string, mixed>
     */
    private function buildCriteriaFromFilter(
        FilterCityCountry $filter,
    ): array {
        $transactionType = $filter
            ->getTransactionType();

        $selectedValue = $this->cleanValue(
            $filter->getSelectedValue()
        );

        $selectedCityName = $this->cleanValue(
            $filter->getSelectedCityName()
        );

        $selectedPostalCode = $this->cleanValue(
            $filter->getSelectedPostalCode()
        );

        $selectedCountryName = $this->cleanValue(
            $filter->getSelectedCountryName()
        );

        $selectedFeatureType = mb_strtolower(
            (string) $this->cleanValue(
                $filter->getSelectedFeatureType()
            )
        );

        $ville = $selectedCityName ?: $selectedValue;
        $cp = $selectedPostalCode;

        /*
         * Les champs cachés Mapbox sont corrects, mais selectedValue
         * représente le type choisi : pays, ville ou code postal.
         * On évite donc de l'utiliser comme ville pour les pays/codes postaux.
         */
        if ('country' === $selectedFeatureType) {
            $ville = null;
            $cp = null;
        } elseif ('postcode' === $selectedFeatureType) {
            $ville = null;
            $cp = $selectedPostalCode ?: $selectedValue;
        } elseif (\in_array($selectedFeatureType, ['place', 'locality'], true)) {
            $ville = $selectedCityName ?: $selectedValue;
            $cp = null;
        }

        return [
            'transactionTypeId' => $transactionType?->getId(),

            /*
             * Champ visible du formulaire.
             */
            'filter' => $this->cleanValue(
                $filter->getFilter()
            ),

            /*
             * Valeur principale sélectionnée par Stimulus.
             */
            'selectedValue' => $selectedValue,

            /*
             * Valeurs utilisées par la recherche Doctrine.
             */
            'ville' => $ville,
            'cp' => $cp,
            'pays' => $selectedCountryName,

            /*
             * Données Mapbox utilisées pour reconstruire
             * le formulaire et préremplir la modale.
             */
            'selectedCountryCode' => $this->cleanValue(
                $filter->getSelectedCountryCode()
            ),

            'selectedRegionName' => $this->cleanValue(
                $filter->getSelectedRegionName()
            ),

            'selectedLatitude' => $this->cleanValue(
                $filter->getSelectedLatitude()
            ),

            'selectedLongitude' => $this->cleanValue(
                $filter->getSelectedLongitude()
            ),

            'selectedFullAddress' => $this->cleanValue(
                $filter->getSelectedFullAddress()
            ),

            'selectedMapboxId' => $this->cleanValue(
                $filter->getSelectedMapboxId()
            ),

            'selectedFeatureType' => '' !== $selectedFeatureType
                ? $selectedFeatureType
                : null,

            /*
             * Valeurs brutes des champs cachés, conservées telles quelles
             * pour la page suivante (ville/cp/pays ci-dessus sont normalisés
             * pour la recherche Doctrine).
             */
            'selectedCityName' => $selectedCityName,
            'selectedPostalCode' => $selectedPostalCode,
            'selectedCountryName' => $selectedCountryName,

            'selectedLocale' => $this->cleanValue(
                $filter->getSelectedLocale()
            ),

            'selectedLocationJson' => $this->cleanValue(
                $filter->getSelectedLocationJson()
            ),
        ];
    }

    /**
     * Reconstruit le formulaire principal depuis
     * les critères stockés dans la session.
     */
    private function buildFilterFromCriteria(
        array $criteria,
    ): FilterCityCountry {
        $filter = new FilterCityCountry();

        $transactionType = null;

        if (!empty($criteria['transactionTypeId'])) {
            $transactionType = $this->entityManager->find(
                CategoryBienTransaction::class,
                $criteria['transactionTypeId']
            );
        }

        $filter->setTransactionType(
            $transactionType
        );

        /*
         * Champ visible.
         */
        $filter->setFilter(
            $criteria['filter'] ?? null
        );

        /*
         * Champs cachés.
         */
        $filter->setSelectedValue(
            $criteria['selectedValue'] ?? null
        );

        $filter->setSelectedCityName(
            $criteria['selectedCityName'] ?? $criteria['ville'] ?? null
        );

        $filter->setSelectedPostalCode(
            $criteria['selectedPostalCode'] ?? $criteria['cp'] ?? null
        );

        $filter->setSelectedCountryName(
            $criteria['selectedCountryName'] ?? $criteria['pays'] ?? null
        );

        $filter->setSelectedCountryCode(
            $criteria['selectedCountryCode'] ?? null
        );

        $filter->setSelectedRegionName(
            $criteria['selectedRegionName'] ?? null
        );

        $filter->setSelectedLatitude(
            $criteria['selectedLatitude'] ?? null
        );

        $filter->setSelectedLongitude(
            $criteria['selectedLongitude'] ?? null
        );

        $filter->setSelectedFullAddress(
            $criteria['selectedFullAddress'] ?? null
        );

        $filter->setSelectedMapboxId(
            $criteria['selectedMapboxId'] ?? null
        );

        $filter->setSelectedFeatureType(
            $criteria['selectedFeatureType'] ?? null
        );

        $filter->setSelectedLocale(
            $criteria['selectedLocale'] ?? null
        );

        $filter->setSelectedLocationJson(
            $criteria['selectedLocationJson'] ?? null
        );

        return $filter;
    }

    /**
     * Construit les valeurs JSON permettant de préremplir
     * les champs pays, ville et quartier de la modale.
     *
     * @return array{
     *     pays: string,
     *     ville: string,
     *     quartier: string
     * }
     */
    private function buildModalLocationPrefill(
        array $criteria,
    ): array {
        $countryName = $this->cleanValue(
            $criteria['pays'] ?? null
        );

        $countryCode = $this->cleanValue(
            $criteria['selectedCountryCode'] ?? null
        );

        $cityName = $this->cleanValue(
            $criteria['ville'] ?? null
        );

        $regionName = $this->cleanValue(
            $criteria['selectedRegionName'] ?? null
        );

        $latitude = $this->cleanValue(
            $criteria['selectedLatitude'] ?? null
        );

        $longitude = $this->cleanValue(
            $criteria['selectedLongitude'] ?? null
        );

        $selectedValue = $this->cleanValue(
            $criteria['selectedValue'] ?? null
        );

        $featureType = mb_strtolower(
            (string) $this->cleanValue(
                $criteria['selectedFeatureType'] ?? null
            )
        );

        /*
         * GeoNames utilise généralement les codes ISO2
         * en lettres majuscules.
         */
        $countryCode = null !== $countryCode
            ? mb_strtoupper($countryCode)
            : null;

        /*
         * =========================
         * PAYS
         * =========================
         */
        $countries = [];

        if (
            null !== $countryName
            || null !== $countryCode
        ) {
            $countries[] = [
                'label' => $countryName
                    ?? $countryCode,

                'code' => $countryCode
                    ?? mb_strtoupper(
                        (string) $countryName
                    ),

                'country_code' => $countryCode
                    ?? mb_strtoupper(
                        (string) $countryName
                    ),

                'country_name' => $countryName
                    ?? $countryCode,
            ];
        }

        /*
         * =========================
         * VILLE
         * =========================
         */
        $cities = [];

        $isCityLevel = null !== $cityName
            && [] !== $countries
            && !\in_array(
                $featureType,
                [
                    'country',
                    'region',
                    'postcode',
                    'district',
                ],
                true
            );

        if ($isCityLevel) {
            $cities[] = [
                'city_name' => $cityName,

                'name' => $cityName,

                'country_code' => $countries[0]['code'],

                'country_name' => $countries[0]['label'],

                'admin_name_1' => $regionName ?? '',

                'lat' => $latitude ?? '',

                'lng' => $longitude ?? '',
            ];
        }

        /*
         * =========================
         * QUARTIER
         * =========================
         */
        $districts = [];

        $isDistrictLevel = $isCityLevel
            && null !== $selectedValue
            && \in_array(
                $featureType,
                [
                    'neighborhood',
                    'locality',
                ],
                true
            )
            && $this->normalizeLocationKey(
                $selectedValue
            ) !== $this->normalizeLocationKey(
                $cityName
            );

        if ($isDistrictLevel) {
            $districts[] = [
                'name' => $selectedValue,

                'district_name' => $selectedValue,

                'city_name' => $cityName,

                'country_code' => $countries[0]['code'],

                'country_name' => $countries[0]['label'],

                'lat' => $latitude ?? '',

                'lng' => $longitude ?? '',
            ];
        }

        return [
            'pays' => json_encode(
                $countries,
                \JSON_UNESCAPED_UNICODE
            ) ?: '[]',

            'ville' => json_encode(
                $cities,
                \JSON_UNESCAPED_UNICODE
            ) ?: '[]',

            'quartier' => json_encode(
                $districts,
                \JSON_UNESCAPED_UNICODE
            ) ?: '[]',
        ];
    }

    /**
     * Normalise une valeur de localisation pour permettre
     * une comparaison fiable.
     */
    private function normalizeLocationKey(
        ?string $value,
    ): string {
        $value = mb_strtolower(
            mb_trim((string) $value)
        );

        $transliterator = \Transliterator::create(
            'NFD; [:Nonspacing Mark:] Remove; NFC'
        );

        $transliterated = $transliterator
            ?->transliterate($value);

        if (\is_string($transliterated)) {
            $value = $transliterated;
        }

        return preg_replace(
            '/\s+/',
            ' ',
            $value
        ) ?? $value;
    }

    /**
     * Récupère les limites visibles de la carte.
     *
     * @return array{
     *     north: float,
     *     south: float,
     *     east: float,
     *     west: float
     * }|null
     */
    private function getValidMapBoundsFromRequest(
        Request $request,
    ): ?array {
        $north = $request->query->get('north');
        $south = $request->query->get('south');
        $east = $request->query->get('east');
        $west = $request->query->get('west');

        if (
            null === $north
            || null === $south
            || null === $east
            || null === $west
            || !is_numeric($north)
            || !is_numeric($south)
            || !is_numeric($east)
            || !is_numeric($west)
        ) {
            return null;
        }

        return [
            'north' => (float) $north,
            'south' => (float) $south,
            'east' => (float) $east,
            'west' => (float) $west,
        ];
    }

    /**
     * Filtre les logements pour ne conserver que ceux
     * présents dans la zone visible de la carte.
     *
     * @param array<int, object> $properties
     * @param array{
     *     north: float,
     *     south: float,
     *     east: float,
     *     west: float
     * } $mapBounds
     *
     * @return array<int, object>
     */
    private function filterPropertiesByMapBounds(
        array $properties,
        array $mapBounds,
    ): array {
        return array_values(
            array_filter(
                $properties,
                static function (
                    object $property,
                ) use ($mapBounds): bool {
                    if (
                        !method_exists(
                            $property,
                            'getLatitude'
                        )
                        || !method_exists(
                            $property,
                            'getLongitude'
                        )
                    ) {
                        return false;
                    }

                    $latitude = $property
                        ->getLatitude();

                    $longitude = $property
                        ->getLongitude();

                    if (
                        null === $latitude
                        || null === $longitude
                    ) {
                        return false;
                    }

                    $latitude = (float) str_replace(
                        ',',
                        '.',
                        (string) $latitude
                    );

                    $longitude = (float) str_replace(
                        ',',
                        '.',
                        (string) $longitude
                    );

                    if (
                        $latitude < $mapBounds['south']
                        || $latitude > $mapBounds['north']
                    ) {
                        return false;
                    }

                    /*
                     * Cas classique : la carte ne traverse pas
                     * le méridien de changement de date.
                     */
                    if (
                        $mapBounds['west']
                        <= $mapBounds['east']
                    ) {
                        return $longitude
                            >= $mapBounds['west']
                            && $longitude
                            <= $mapBounds['east'];
                    }

                    /*
                     * Cas où la carte traverse la longitude 180°.
                     */
                    return $longitude
                        >= $mapBounds['west']
                        || $longitude
                        <= $mapBounds['east'];
                }
            )
        );
    }

    /**
     * Nettoie une valeur reçue depuis un formulaire.
     */
    private function cleanValue(
        mixed $value,
    ): ?string {
        if (null === $value) {
            return null;
        }

        $value = mb_trim(
            (string) $value
        );

        if ('' === $value) {
            return null;
        }

        return $value;
    }

    /**
     * Filtres de la modale enregistrés avec la recherche en session
     * (ex. liens « type de bien » du footer), au format de modal_filter.
     *
     * @return array<string, mixed>
     */
    private function getSessionModalFilter(array $criteria): array
    {
        $modalFilter = $criteria['modalFilter'] ?? [];

        return \is_array($modalFilter) ? $modalFilter : [];
    }

    /**
     * Recherche lancée depuis un lien du footer (type de bien ou ville, filtres en session) :
     * le pays suit celui de l'URL (/ma-fr → Maroc). Si l'utilisateur change de pays
     * avec le sélecteur, le même searchToken est réutilisé sous un autre préfixe ;
     * les critères, le filtre pays de la modale et donc la requête SQL sont alors
     * re-localisés sur ce pays, puis enregistrés en session (pagination, carte).
     *
     * @param array<string, mixed> $criteria
     *
     * @return array<string, mixed>
     */
    private function localizeSessionModalFilterCountry(Request $request, string $searchToken, array $criteria): array
    {
        $modalFilter = $this->getSessionModalFilter($criteria);
        $countryCode = mb_strtoupper((string) $request->attributes->get(UrlCountryResolver::ROUTE_PARAM, ''));

        /*
         * Pays de l'URL au lancement de la recherche : tant que l'utilisateur
         * ne change pas de pays, la recherche est conservée telle quelle
         * (ex. villes françaises proposées par défaut sur /us-en/).
         */
        $searchCountryCode = mb_strtoupper((string) ($criteria['urlCountry'] ?? $criteria['selectedCountryCode'] ?? ''));

        if (
            [] === $modalFilter
            || !Countries::exists($countryCode)
            || $countryCode === $searchCountryCode
        ) {
            return $criteria;
        }

        $countryName = Countries::getName($countryCode, $request->getLocale());

        $criteria['urlCountry'] = $countryCode;
        $criteria['pays'] = $countryName;
        $criteria['selectedCountryCode'] = $countryCode;
        $criteria['selectedCountryName'] = $countryName;

        /* Noms stockés sur les annonces : langue du site, français et anglais. */
        $modalFilter['pays'] = array_values(array_unique([
            $countryName,
            Countries::getName($countryCode, 'fr'),
            Countries::getName($countryCode, 'en'),
        ]));

        /*
         * Lien « Par localité » : la ville appartient à l'ancien pays,
         * la recherche porte alors sur tout le nouveau pays.
         */
        if (isset($modalFilter['ville'])) {
            unset($modalFilter['ville']);

            $criteria['filter'] = $countryName;
            $criteria['selectedValue'] = null;
            $criteria['ville'] = null;
            $criteria['selectedCityName'] = null;
            $criteria['selectedFeatureType'] = 'country';
        }

        $criteria['modalFilter'] = $modalFilter;

        $request->getSession()->set('property_search_'.$searchToken, $criteria);

        return $criteria;
    }

    /**
     * Extrait les filtres de la modale depuis l’URL.
     *
     * @return array<string, mixed>
     */
    private function extractFormFilters(
        Request $request,
    ): array {
        if (
            $request->query->has('modal_filter')
        ) {
            return $request
                ->query
                ->all('modal_filter');
        }

        $query = $request->query->all();

        foreach ($query as $value) {
            if (\is_array($value)) {
                return $value;
            }
        }

        return $query;
    }
}
