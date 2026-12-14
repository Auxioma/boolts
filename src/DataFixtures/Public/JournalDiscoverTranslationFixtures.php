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

namespace App\DataFixtures\Public;

use App\DataFixtures\FixtureEntityHelper;
use App\Entity\Translation;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Yaml\Yaml;

/**
 * Textes des quatre articles France du slider de la home (templates/public/journal/discover/).
 *
 * Les textes viennent de translations/journal.{langue}.yaml, seule source à modifier. Une fois
 * chargés, ceux de la base sont prioritaires : recharger cette fixture après chaque modification.
 */
final class JournalDiscoverTranslationFixtures extends Fixture
{
    private const LOCALES = ['fr', 'en', 'es', 'de', 'pt', 'it', 'nl', 'hu'];

    private const ARTICLES = ['editors_picks', 'living_in', 'properties_to_renovate', 'property_crush'];

    public function __construct(
        #[Autowire('%kernel.project_dir%/translations')]
        private readonly string $translationsDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::LOCALES as $locale) {
            $journal = Yaml::parseFile($this->translationsDir.'/journal.'.$locale.'.yaml');

            foreach (self::ARTICLES as $article) {
                foreach ($this->flatten($journal[$article]['fr'], $article.'.fr') as $key => $value) {
                    $translation = FixtureEntityHelper::findOrCreate($manager, Translation::class, [
                        'translationKey' => $key,
                        'locale' => $locale,
                    ]);
                    $translation->setTranslationKey($key);
                    $translation->setLocale($locale);
                    $translation->setTranslation($value);
                    $translation->setPage('journal');
                }
            }
        }

        $manager->flush();
    }

    /**
     * @param array<int|string, mixed> $texts
     *
     * @return array<string, string>
     */
    private function flatten(array $texts, string $prefix): array
    {
        $flat = [];
        foreach ($texts as $name => $value) {
            $key = $prefix.'.'.$name;
            $flat += \is_array($value) ? $this->flatten($value, $key) : [$key => (string) $value];
        }

        return $flat;
    }
}
