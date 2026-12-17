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

namespace App\Service\Property;

use App\Entity\Property;
use App\Entity\PropertyTranslation;
use App\Service\Intl\CountryNameResolver;
use App\Service\MapboxAddressTranslator;
use App\Service\Translation\PropertyTextTranslator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Propage ce que l'agence a saisi dans une langue vers toutes les langues du
 * site (%app.languages%). À appeler après la soumission du formulaire et avant
 * le flush.
 *
 * Les traductions sont toujours lues avec translate($locale, false) : avec le
 * repli par défaut, une langue absente renverrait l'entité anglaise, qui
 * serait alors écrasée.
 */
final class PropertyTranslationSynchronizer
{
    private const array ADDRESS_FIELDS = [
        'adresse',
        'ville',
        'pays',
        'fullAddress',
        'region',
        'district',
        'locality',
        'neighborhood',
        'poi',
    ];

    /**
     * @param list<string> $locales
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly MapboxAddressTranslator $mapboxAddressTranslator,
        private readonly PropertyTextTranslator $textTranslator,
        private readonly CountryNameResolver $countryNameResolver,
        #[Autowire('%app.languages%')]
        private readonly array $locales,
    ) {
    }

    /**
     * Adresse : Mapbox la fournit dans chaque langue. Sans réponse Mapbox, on
     * reprend la saisie (pays traduit) pour les champs modifiés ou vides.
     */
    public function syncAddress(Property $property): void
    {
        // Entité dans laquelle le formulaire vient d'écrire (langue courante ou repli).
        $submitted = $this->submittedTranslation($property);
        $original = $this->originalData($submitted);
        $values = [];

        foreach (self::ADDRESS_FIELDS as $field) {
            $values[$field] = $submitted->{'get'.ucfirst($field)}();
        }

        $countryCode = $this->countryNameResolver->toAlphaTwoCode($values['pays']);

        foreach ($this->locales as $locale) {
            $translation = $property->translate($locale, false);
            $address = $this->fetchAddress($property, $locale);

            if (null !== $address) {
                /*
                 * Le code ISO du pays n'est pas traduisible : on le pose sur
                 * le bien à partir de la réponse Mapbox (source fiable).
                 */
                if (null !== $address['codeIsoPays']) {
                    $property->setCodeIsoPays($address['codeIsoPays']);
                }

                foreach (self::ADDRESS_FIELDS as $field) {
                    $translation->{'set'.ucfirst($field)}($address[$field]);
                }

                continue;
            }

            foreach (self::ADDRESS_FIELDS as $field) {
                $changed = $values[$field] !== ($original[$field] ?? null);

                if (!$changed && !$this->isBlank($translation->{'get'.ucfirst($field)}())) {
                    continue;
                }

                $value = 'pays' === $field
                    ? $this->countryNameResolver->toName($countryCode, $locale) ?? $values['pays']
                    : $values[$field];

                $translation->{'set'.ucfirst($field)}($value);
            }
        }

        $property->mergeNewTranslations();
    }

    /**
     * Titre et description : traduits depuis la langue du formulaire. Si le
     * texte n'a pas changé, seules les langues encore non traduites le sont.
     */
    public function syncDescription(Property $property, string $formLocale): void
    {
        $submitted = $this->submittedTranslation($property);
        $original = $this->originalData($submitted);
        $title = $submitted->getTitreDuLogement();
        $description = $submitted->getDescriptionLogement();

        if ($this->isBlank($title) && $this->isBlank($description)) {
            return;
        }

        $changed = $title !== ($original['titreDuLogement'] ?? null)
            || $description !== ($original['descriptionLogement'] ?? null);

        /*
         * Texte inchangé : il est dans la langue de l'entité affichée, qui
         * peut être la langue de repli si celle du formulaire n'existe pas.
         */
        $sourceLocale = $changed && \in_array($formLocale, $this->locales, true)
            ? $formLocale
            : $submitted->getLocale();

        $targets = [];

        foreach ($this->locales as $locale) {
            if ($locale === $sourceLocale) {
                continue;
            }

            $translation = $property->translate($locale, false);

            if ($changed || $this->isUntranslated($translation, $title, $description)) {
                $targets[] = $locale;
            }
        }

        $results = $this->textTranslator->translate((string) $title, (string) $description, $targets);

        foreach ([$sourceLocale, ...$targets] as $locale) {
            // Traduction en échec : texte d'origine, retraduit au prochain enregistrement.
            $result = $results[$locale] ?? null;

            $property->translate($locale, false)
                ->setTitreDuLogement(null !== $result && '' !== $result['title'] ? $result['title'] : $title)
                ->setDescriptionLogement(null !== $result && '' !== $result['description'] ? $result['description'] : $description);
        }

        $property->mergeNewTranslations();
    }

    private function submittedTranslation(Property $property): PropertyTranslation
    {
        $translation = $property->translate();
        \assert($translation instanceof PropertyTranslation);

        return $translation;
    }

    /**
     * Valeurs en base avant la soumission du formulaire ([] si nouvelle).
     *
     * @return array<string, mixed>
     */
    private function originalData(PropertyTranslation $translation): array
    {
        return $this->entityManager->getUnitOfWork()->getOriginalEntityData($translation);
    }

    /**
     * @return array<string, string|null>|null
     */
    private function fetchAddress(Property $property, string $locale): ?array
    {
        $mapboxId = $property->getMapboxId() ?? '';

        if ('' === $mapboxId || str_starts_with($mapboxId, 'fixture-')) {
            return null;
        }

        return $this->mapboxAddressTranslator->translateByMapboxId(
            mapboxId: $mapboxId,
            sessionToken: $property->getSessionIdMapbox() ?? '',
            locale: $locale,
        );
    }

    private function isUntranslated(PropertyTranslation $translation, ?string $title, ?string $description): bool
    {
        // La description est le repère le plus fiable : un titre court peut être identique dans deux langues.
        return $this->isBlank($description)
            ? $this->isBlank($translation->getTitreDuLogement()) || $translation->getTitreDuLogement() === $title
            : $this->isBlank($translation->getDescriptionLogement()) || $translation->getDescriptionLogement() === $description;
    }

    private function isBlank(?string $value): bool
    {
        return null === $value || '' === mb_trim($value);
    }
}
