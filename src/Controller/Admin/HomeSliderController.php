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

namespace App\Controller\Admin;

use App\Controller\Public\Journal\DiscoverController;
use App\Entity\HomeSlide;
use App\Repository\HomeSlideRepository;
use App\Service\HomeSlider\SlideContentNormalizer;
use App\Service\Intl\VisitorLocaleResolver;
use App\Twig\HomeSliderExtension;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Intl\Countries;
use Symfony\Component\Intl\Languages;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Image;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Slider « Achetez. Louez. Partout. » de l'accueil : liste des cartes par pays et builder.
 */
#[AdminRoute('/home-slider', name: 'home_slider')]
#[IsGranted('ROLE_ADMIN')]
final class HomeSliderController extends AbstractController
{
    private const string CSRF_ID = 'home_slider';

    /** Images du projet proposées dans la bibliothèque du builder. */
    private const string LIBRARY_PATH = 'images/slider/builder/';

    /** Pages Discover du journal vers lesquelles une carte peut pointer. */
    private const array LINK_PAGES = [
        'property_crush' => 'Votre prochain crush immobilier',
        'editors_picks' => 'Nos coups de cœur',
        'living_in' => 'Vivre à… (Bordeaux / Casablanca)',
        'properties_to_renovate' => 'Des biens à rénover',
        'coastal_living' => 'Vivre à la mer',
        'affordable_homes' => 'Devenez propriétaire pour moins de…',
        'where_to_invest' => 'Les villes où investir',
        'agency_spotlight' => 'Les agences qui ont la cote (Marseille / Marrakech)',
        'country_living' => 'Maisons à la campagne',
    ];

    public function __construct(
        private readonly HomeSlideRepository $homeSlideRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly SlideContentNormalizer $normalizer,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    #[AdminRoute('', name: 'index', options: ['methods' => ['GET']])]
    public function index(Request $request): Response
    {
        $country = $this->country($request->query->getString('country', DiscoverController::COUNTRIES[0]));

        return $this->render('admin/home_slider/index.html.twig', [
            'country' => $country,
            'countries' => $this->countryNames(),
            'rows' => $this->homeSlideRepository->findByCountryGroupedByRow($country),
            'canvas' => SlideContentNormalizer::CANVAS,
        ]);
    }

    #[AdminRoute('/new', name: 'new', options: ['methods' => ['POST']])]
    public function new(Request $request): Response
    {
        $this->assertCsrf($request);
        $country = $this->country($request->request->getString('country'));
        $row = HomeSlide::ROW_BOTTOM === $request->request->getString('row') ? HomeSlide::ROW_BOTTOM : HomeSlide::ROW_TOP;

        // Inactive tant que l'administrateur ne l'a pas composée puis activée.
        $slide = (new HomeSlide())
            ->setCountry($country)
            ->setRow($row)
            ->setPosition($this->homeSlideRepository->nextPosition($country, $row))
            ->setName('Nouvelle carte')
            ->setActive(false)
            ->setContent($this->normalizer->normalize([]));
        $this->entityManager->persist($slide);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_home_slider_edit', ['id' => $slide->getId()]);
    }

    #[AdminRoute('/{id}/edit', name: 'edit', options: ['methods' => ['GET'], 'requirements' => ['id' => '\d+']])]
    public function edit(HomeSlide $slide, HomeSliderExtension $homeSlider, TranslatorInterface $translator): Response
    {
        $locales = [];
        $buttonTexts = [];

        foreach (VisitorLocaleResolver::SUPPORTED as $locale) {
            $locales[$locale] = mb_ucfirst(Languages::getName($locale, 'fr'));
            $buttonTexts[$locale] = $translator->trans('home.partout.more', [], null, $locale);
        }

        return $this->render('admin/home_slider/edit.html.twig', [
            'slide' => $slide,
            'countries' => $this->countryNames(),
            'link_pages' => self::LINK_PAGES,
            'locales' => $locales,
            'builder' => [
                'content' => $this->normalizer->normalize($slide->getContent()),
                'canvas' => SlideContentNormalizer::CANVAS[$slide->getRow()],
                'locales' => $locales,
                'library' => $this->library($homeSlider),
                'buttonTexts' => $buttonTexts,
            ],
        ]);
    }

    #[AdminRoute('/{id}/save', name: 'save', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function save(HomeSlide $slide, Request $request): JsonResponse
    {
        $this->assertCsrf($request);
        $data = $request->toArray();
        $name = mb_substr(mb_trim((string) ($data['name'] ?? '')), 0, 120);
        $linkPage = (string) ($data['linkPage'] ?? '');
        $linkUrl = mb_trim((string) ($data['linkUrl'] ?? ''));

        if ('' === $name) {
            return $this->json(['error' => 'Donnez un nom à la carte.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        if (!isset(self::LINK_PAGES[$linkPage])) {
            $linkPage = null;

            if (mb_strlen($linkUrl) > 255 || 1 !== preg_match('~^(https?://[^\s]+|/(?!/)[^\s]*)$~i', $linkUrl)) {
                return $this->json(
                    ['error' => 'Lien du bouton : choisissez une page, ou saisissez une adresse commençant par https:// ou /.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
        }

        $slide
            ->setName($name)
            ->setActive((bool) ($data['active'] ?? false))
            ->setLinkPage($linkPage)
            ->setLinkUrl(null === $linkPage ? $linkUrl : null)
            ->setContent($this->normalizer->normalize(\is_array($data['content'] ?? null) ? $data['content'] : []));
        $this->entityManager->flush();

        // Le contenu nettoyé est renvoyé : le builder affiche ainsi exactement ce qui est en ligne.
        return $this->json(['content' => $slide->getContent()]);
    }

    #[AdminRoute('/{id}/duplicate', name: 'duplicate', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function duplicate(HomeSlide $slide, Request $request): Response
    {
        $this->assertCsrf($request);
        $country = $this->country($request->request->getString('country', $slide->getCountry()));

        $copy = (new HomeSlide())
            ->setCountry($country)
            ->setRow($slide->getRow())
            ->setPosition($this->homeSlideRepository->nextPosition($country, $slide->getRow()))
            ->setName(mb_substr($slide->getName().' (copie)', 0, 120))
            ->setActive(false)
            ->setLinkPage($slide->getLinkPage())
            ->setLinkUrl($slide->getLinkUrl())
            ->setContent($slide->getContent());
        $this->entityManager->persist($copy);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_home_slider_index', ['country' => $country]);
    }

    #[AdminRoute('/{id}/toggle', name: 'toggle', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function toggle(HomeSlide $slide, Request $request): Response
    {
        $this->assertCsrf($request);
        $slide->setActive(!$slide->isActive());
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_home_slider_index', ['country' => $slide->getCountry()]);
    }

    #[AdminRoute('/{id}/delete', name: 'delete', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function delete(HomeSlide $slide, Request $request): Response
    {
        $this->assertCsrf($request);
        $country = $slide->getCountry();
        $this->entityManager->remove($slide);
        $this->entityManager->flush();
        $this->addFlash('success', 'La carte a été supprimée.');

        return $this->redirectToRoute('admin_home_slider_index', ['country' => $country]);
    }

    /**
     * Nouvel ordre d'une rangée, après un glisser-déposer dans la liste.
     */
    #[AdminRoute('/reorder', name: 'reorder', options: ['methods' => ['POST']])]
    public function reorder(Request $request): JsonResponse
    {
        $this->assertCsrf($request);
        $ids = $request->toArray()['ids'] ?? [];
        $slides = $this->homeSlideRepository->findBy(['id' => \is_array($ids) ? $ids : []]);

        foreach ($slides as $slide) {
            $slide->setPosition(1 + (int) array_search($slide->getId(), $ids, false));
        }

        $this->entityManager->flush();

        return $this->json(['ok' => true]);
    }

    #[AdminRoute('/upload', name: 'upload', options: ['methods' => ['POST']])]
    public function upload(Request $request, ValidatorInterface $validator): JsonResponse
    {
        $this->assertCsrf($request);
        $file = $request->files->get('image');

        if (!$file instanceof UploadedFile) {
            return $this->json(['error' => 'Aucune image reçue (fichier trop lourd ?).'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $errors = $validator->validate($file, new Image(
            maxSize: '8M',
            mimeTypes: ['image/jpeg', 'image/png', 'image/webp', 'image/avif'],
            maxSizeMessage: 'L’image dépasse 8 Mo.',
            mimeTypesMessage: 'Format non pris en charge : utilisez JPG, PNG, WebP ou AVIF.',
            sizeNotDetectedMessage: 'Ce fichier n’est pas une image valide.',
        ));

        if (\count($errors) > 0) {
            return $this->json(['error' => $errors[0]->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $name = bin2hex(random_bytes(10)).'.'.$file->guessExtension();

        try {
            $file->move($this->projectDir.'/public'.SlideContentNormalizer::UPLOAD_PATH, $name);
        } catch (FileException) {
            return $this->json(['error' => 'L’image n’a pas pu être enregistrée sur le serveur.'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $path = SlideContentNormalizer::UPLOAD_PATH.$name;

        return $this->json(['path' => $path, 'url' => $path]);
    }

    /**
     * @return array<string, string> chemin enregistré => URL publique, les plus récents téléversements d'abord
     */
    private function library(HomeSliderExtension $homeSlider): array
    {
        $uploads = glob($this->projectDir.'/public'.SlideContentNormalizer::UPLOAD_PATH.'*.*') ?: [];
        usort($uploads, static fn (string $a, string $b): int => filemtime($b) <=> filemtime($a));
        $library = [];

        foreach ($uploads as $file) {
            $path = SlideContentNormalizer::UPLOAD_PATH.basename($file);
            $library[$path] = $path;
        }

        foreach (glob($this->projectDir.'/assets/'.self::LIBRARY_PATH.'*.*') ?: [] as $file) {
            $path = self::LIBRARY_PATH.basename($file);
            $library[$path] = $homeSlider->image($path);
        }

        return $library;
    }

    private function country(string $country): string
    {
        if (!\in_array($country, DiscoverController::COUNTRIES, true)) {
            throw $this->createNotFoundException();
        }

        return $country;
    }

    /**
     * @return array<string, string>
     */
    private function countryNames(): array
    {
        $names = [];

        foreach (DiscoverController::COUNTRIES as $country) {
            $names[$country] = Countries::getName(mb_strtoupper($country), 'fr');
        }

        return $names;
    }

    private function assertCsrf(Request $request): void
    {
        $token = $request->headers->get('X-CSRF-Token') ?? $request->request->getString('_token');

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
