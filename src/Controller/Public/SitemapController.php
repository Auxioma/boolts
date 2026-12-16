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

use App\Controller\Public\Journal\DiscoverController;
use App\Entity\Enum\StatutAnnonceImmobiliere;
use App\Entity\PropertyImage;
use App\Entity\User;
use App\Repository\PropertyRepository;
use App\Routing\PublicRoute;
use App\Service\Intl\UrlCountryResolver;
use App\Service\Intl\VisitorLocaleResolver;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\UrlHelper;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Vich\UploaderBundle\Templating\Helper\UploaderHelper;

/**
 * Sitemap du site, généré à la demande depuis les routes et la base de données.
 *
 *  - /sitemap.xml : index des sitemaps ;
 *  - /sitemap-pages-1.xml : accueil, navbar, footer et journal ;
 *  - /sitemap-properties-{n}.xml : annonces publiées ;
 *  - /sitemap-agencies-{n}.xml : agences ayant au moins une annonce publiée.
 *
 * Les annonces et agences portent leurs photos (extension Google Images, balises image:image).
 */
final class SitemapController extends AbstractController
{
    /**
     * Éléments par fichier. Chacun produit une URL par langue : on reste ainsi
     * sous les limites du protocole (50 000 URLs et 50 Mo par fichier), photos comprises.
     */
    private const int ITEMS_PER_FILE = 1000;

    /** Maximum de balises image:image par URL accepté par Google. */
    private const int MAX_IMAGES_PER_URL = 1000;

    private const int CACHE_TTL = 3600;

    private const string SITEMAP_NAMESPACE = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    /** Une nouvelle page ajoutée dans l'un de ces dossiers apparaît d'elle-même dans le sitemap. */
    private const array PAGE_NAMESPACES = [
        'App\\Controller\\Public\\Footer\\',
        'App\\Controller\\Public\\Journal\\',
        'App\\Controller\\Public\\Navbar\\',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyRepository $propertyRepository,
        private readonly RouterInterface $router,
        private readonly UrlCountryResolver $urlCountryResolver,
        private readonly UploaderHelper $uploaderHelper,
        private readonly UrlHelper $urlHelper,
    ) {
    }

    #[Route(path: '/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function index(): Response
    {
        $files = [
            'pages' => 1,
            'properties' => $this->countFiles($this->propertiesQuery(), 'p.id'),
            'agencies' => $this->countFiles($this->agenciesQuery(), 'u.id'),
        ];

        $xml = $this->startXml('sitemapindex');

        foreach ($files as $section => $total) {
            for ($page = 1; $page <= $total; ++$page) {
                $xml->startElement('sitemap');
                $xml->writeElement('loc', $this->generateUrl('app_sitemap_section', [
                    'section' => $section,
                    'page' => $page,
                ], UrlGeneratorInterface::ABSOLUTE_URL));
                $xml->endElement();
            }
        }

        return $this->xmlResponse($xml);
    }

    #[Route(
        path: '/sitemap-{section}-{page}.xml',
        name: 'app_sitemap_section',
        requirements: ['section' => 'pages|properties|agencies', 'page' => '[1-9]\d{0,5}'],
        methods: ['GET']
    )]
    public function section(string $section, int $page): Response
    {
        $entries = match ($section) {
            'properties' => $this->detailEntries($this->propertiesQuery(), 'p.id', 'app_public_detail_bien', $page),
            'agencies' => $this->detailEntries($this->agenciesQuery(), 'u.id', 'app_public_detail_agence', $page),
            default => 1 === $page ? $this->pageEntries() : [],
        };

        if ([] === $entries) {
            throw $this->createNotFoundException('Sitemap introuvable.');
        }

        $xml = $this->startXml('urlset');
        $xml->writeAttribute('xmlns:image', 'http://www.google.com/schemas/sitemap-image/1.1');

        foreach ($entries as $entry) {
            $this->writeEntry($xml, ...$entry);
        }

        return $this->xmlResponse($xml);
    }

    /**
     * Pages sans contenu en base, pour les pays ayant des annonces publiées et le pays par défaut
     * (et non tous les pays de la table, dont les pages seraient vides).
     *
     * @return list<array{route: string, params: array<string, string>, updatedAt: null, images: list<string>}>
     */
    private function pageEntries(): array
    {
        $countries = [$this->urlCountryResolver->defaultCountry()];

        foreach (array_keys($this->propertyRepository->countPublishedByCountry()) as $iso) {
            if ($this->urlCountryResolver->exists($iso)) {
                $countries[] = mb_strtolower($iso);
            }
        }

        $countries = array_unique($countries);
        $entries = [];

        foreach ($this->router->getRouteCollection() as $name => $route) {
            $isPage = 'app_home' === $name || array_any(
                self::PAGE_NAMESPACES,
                static fn (string $namespace): bool => str_starts_with((string) $route->getDefault('_controller'), $namespace),
            );

            if (!$isPage || !str_starts_with($route->getPath(), PublicRoute::PREFIX)) {
                continue;
            }

            $variables = array_diff($route->compile()->getPathVariables(), ['_locale', UrlCountryResolver::ROUTE_PARAM]);
            $cities = DiscoverController::CITIES[str_replace('app_journal_discover_', '', $name)] ?? [];

            foreach ($countries as $country) {
                // Certaines pages n'existent que dans quelques pays (journal).
                if (1 !== preg_match('/^(?:'.$route->getRequirement(UrlCountryResolver::ROUTE_PARAM).')$/', $country)) {
                    continue;
                }

                $params = [UrlCountryResolver::ROUTE_PARAM => $country];

                if (['city'] === array_values($variables) && isset($cities[$country])) {
                    $params['city'] = $cities[$country];
                } elseif ([] !== $variables) {
                    continue;
                }

                $entries[] = ['route' => $name, 'params' => $params, 'updatedAt' => null, 'images' => []];
            }
        }

        return $entries;
    }

    /**
     * Fiches annonce ou agence, chacune sous l'URL de son propre pays.
     *
     * @return list<array{route: string, params: array<string, string>, updatedAt: ?\DateTimeImmutable, images: list<string>}>
     */
    private function detailEntries(QueryBuilder $query, string $idField, string $route, int $page): array
    {
        $rows = $query
            ->orderBy($idField, 'ASC')
            ->setFirstResult(($page - 1) * self::ITEMS_PER_FILE)
            ->setMaxResults(self::ITEMS_PER_FILE)
            ->getQuery()
            ->getArrayResult();

        $ids = array_column($rows, 'id');
        $images = 'app_public_detail_bien' === $route ? $this->propertyImages($ids) : $this->agencyImages($ids);

        return array_map(fn (array $row): array => [
            'route' => $route,
            'params' => [
                UrlCountryResolver::ROUTE_PARAM => $this->urlCountryResolver->exists($row['iso'])
                    ? mb_strtolower($row['iso'])
                    : $this->urlCountryResolver->defaultCountry(),
                'slug' => $row['slug'],
            ],
            'updatedAt' => $row['updatedAt'],
            'images' => \array_slice($images[$row['id']] ?? [], 0, self::MAX_IMAGES_PER_URL),
        ], $rows);
    }

    /**
     * Photos des annonces, dans l'ordre d'affichage de la fiche.
     *
     * @param list<int> $ids
     *
     * @return array<int, list<string>>
     */
    private function propertyImages(array $ids): array
    {
        /** @var list<PropertyImage> $pictures */
        $pictures = $this->entityManager->createQueryBuilder()
            ->select('i')
            ->from(PropertyImage::class, 'i')
            ->andWhere('i.property IN (:ids)')
            ->andWhere("i.imageName <> ''")
            ->setParameter('ids', $ids)
            ->orderBy('i.position', 'ASC')
            ->getQuery()
            ->getResult();

        $images = [];

        foreach ($pictures as $picture) {
            $url = $this->imageUrl($picture);

            if (null !== $url) {
                $images[(int) $picture->getProperty()?->getId()][] = $url;
            }
        }

        return $images;
    }

    /**
     * Photo de profil des agences.
     *
     * @param list<int> $ids
     *
     * @return array<int, list<string>>
     */
    private function agencyImages(array $ids): array
    {
        // billingProfile est joint pour éviter une requête par agence (relation OneToOne inverse).
        /** @var list<User> $agencies */
        $agencies = $this->entityManager->createQueryBuilder()
            ->select('u', 'billing')
            ->from(User::class, 'u')
            ->leftJoin('u.billingProfile', 'billing')
            ->andWhere('u.id IN (:ids)')
            ->andWhere("u.imageName <> ''")
            ->setParameter('ids', $ids)
            ->getQuery()
            ->getResult();

        $images = [];

        foreach ($agencies as $agency) {
            $url = $this->imageUrl($agency);

            if (null !== $url) {
                $images[(int) $agency->getId()][] = $url;
            }
        }

        return $images;
    }

    private function imageUrl(PropertyImage|User $entity): ?string
    {
        $path = $this->uploaderHelper->asset($entity, 'imageFile');

        return null !== $path ? $this->urlHelper->getAbsoluteUrl($path) : null;
    }

    private function propertiesQuery(): QueryBuilder
    {
        return $this->propertyRepository->createQueryBuilder('p')
            ->select('p.id AS id', 'p.slug AS slug', 'p.codeIsoPays AS iso', 'p.updatedAt AS updatedAt')
            ->andWhere('p.statut = :statut')
            ->andWhere("p.slug <> ''")
            ->setParameter('statut', StatutAnnonceImmobiliere::PUBLIEE);
    }

    private function agenciesQuery(): QueryBuilder
    {
        $published = $this->propertyRepository->createQueryBuilder('p')
            ->select('1')
            ->andWhere('p.user = u')
            ->andWhere('p.statut = :statut');

        $query = $this->entityManager->createQueryBuilder();

        return $query
            ->select('u.id AS id', 'u.slug AS slug', 'pays.iso AS iso', 'u.updatedAt AS updatedAt')
            ->from(User::class, 'u')
            ->leftJoin('u.pays', 'pays')
            ->andWhere("u.slug <> ''")
            ->andWhere('u.deletedAt IS NULL')
            ->andWhere($query->expr()->exists($published->getDQL()))
            ->setParameter('statut', StatutAnnonceImmobiliere::PUBLIEE);
    }

    private function countFiles(QueryBuilder $query, string $idField): int
    {
        $total = (int) $query->select('COUNT('.$idField.')')->getQuery()->getSingleScalarResult();

        return (int) ceil($total / self::ITEMS_PER_FILE);
    }

    /**
     * Une balise <url> par langue. Les hreflang sont déjà dans le <head> des pages
     * (templates/base.html.twig) ; des balises xhtml:link ici empêcheraient en plus
     * les navigateurs d'afficher l'arborescence XML.
     *
     * @param array<string, string> $params
     * @param list<string>          $images
     */
    private function writeEntry(\XMLWriter $xml, string $route, array $params, ?\DateTimeImmutable $updatedAt, array $images): void
    {
        foreach (VisitorLocaleResolver::SUPPORTED as $locale) {
            $xml->startElement('url');
            $xml->writeElement('loc', $this->generateUrl($route, ['_locale' => $locale] + $params, UrlGeneratorInterface::ABSOLUTE_URL));

            if (null !== $updatedAt) {
                $xml->writeElement('lastmod', $updatedAt->format(\DateTimeInterface::ATOM));
            }

            foreach ($images as $image) {
                $xml->startElement('image:image');
                $xml->writeElement('image:loc', $image);
                $xml->endElement();
            }

            $xml->endElement();
        }
    }

    private function startXml(string $root): \XMLWriter
    {
        $xml = new \XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('  ');
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement($root);
        $xml->writeAttribute('xmlns', self::SITEMAP_NAMESPACE);

        return $xml;
    }

    private function xmlResponse(\XMLWriter $xml): Response
    {
        $xml->endElement();
        $xml->endDocument();

        $response = new Response($xml->outputMemory(), Response::HTTP_OK, ['Content-Type' => 'application/xml; charset=UTF-8']);
        $response->setPublic();
        $response->setMaxAge(self::CACHE_TTL);

        return $response;
    }
}
