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

namespace App\Tests\Service\Property;

use App\Entity\Property;
use App\Service\Intl\CountryNameResolver;
use App\Service\MapboxAddressTranslator;
use App\Service\Property\PropertyTranslationSynchronizer;
use App\Service\Translation\PropertyTextTranslator;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class PropertyTranslationSynchronizerTest extends TestCase
{
    private const array LOCALES = ['fr', 'en', 'es', 'de', 'pt', 'it', 'nl', 'hu'];

    /** @var list<string> */
    private array $translatedInto = [];

    public function testAddressIsStoredInEverySiteLanguage(): void
    {
        $property = $this->property('es')->setMapboxId('abc')->setVille('tecleado');
        $this->synchronizer()->syncAddress($property);

        self::assertCount(8, $property->getTranslations());
        foreach (self::LOCALES as $locale) {
            self::assertSame('ville-'.$locale, $property->translate($locale, false)->getVille());
        }
        self::assertSame('FR', $property->getCodeIsoPays());
    }

    public function testAddressFallsBackToSubmittedValuesWhenMapboxFails(): void
    {
        $property = $this->property('es')->setMapboxId('abc')->setVille('París')->setPays('Francia');
        $this->synchronizer(mapboxStatus: 500)->syncAddress($property);

        self::assertSame('París', $property->translate('hu', false)->getVille());
        self::assertSame('Franciaország', $property->translate('hu', false)->getPays());
        self::assertSame('Frankreich', $property->translate('de', false)->getPays());
    }

    public function testDescriptionIsTranslatedFromTheFormLanguage(): void
    {
        $property = $this->property('es')->setTitreDuLogement('Piso')->setDescriptionLogement('Bonito piso');
        $this->synchronizer()->syncDescription($property, 'es');

        self::assertSame('Piso', $property->translate('es', false)->getTitreDuLogement());
        self::assertSame('Piso [German]', $property->translate('de', false)->getTitreDuLogement());
        self::assertSame('Bonito piso [French]', $property->translate('fr', false)->getDescriptionLogement());
        self::assertCount(7, $this->translatedInto);
    }

    public function testDescriptionKeepsSourceTextWhenTranslationFails(): void
    {
        $property = $this->property('es')->setTitreDuLogement('Piso')->setDescriptionLogement('Bonito piso');
        $this->synchronizer(aiStatus: 500)->syncDescription($property, 'es');

        self::assertCount(8, $property->getTranslations());
        self::assertSame('Bonito piso', $property->translate('hu', false)->getDescriptionLogement());
    }

    public function testUnchangedDescriptionOnlyFillsMissingLanguages(): void
    {
        $property = $this->property('es');
        foreach (['en' => 'Nice flat', 'fr' => 'Bel appartement'] as $locale => $text) {
            $property->translate($locale, false)->setTitreDuLogement($text)->setDescriptionLogement($text);
        }
        $property->mergeNewTranslations();

        // Formulaire espagnol : l'anglais (repli) est affiché et renvoyé tel quel.
        $this->synchronizer(original: ['titreDuLogement' => 'Nice flat', 'descriptionLogement' => 'Nice flat'])
            ->syncDescription($property, 'es');

        self::assertSame('Nice flat', $property->translate('en', false)->getDescriptionLogement());
        self::assertSame('Bel appartement', $property->translate('fr', false)->getDescriptionLogement());
        self::assertSame('Nice flat [Spanish]', $property->translate('es', false)->getDescriptionLogement());
        self::assertCount(6, $this->translatedInto);
    }

    private function property(string $currentLocale): Property
    {
        $property = new Property();
        $property->setDefaultLocale('en');
        $property->setCurrentLocale($currentLocale);

        return $property;
    }

    /**
     * @param array<string, mixed> $original
     */
    private function synchronizer(int $mapboxStatus = 200, int $aiStatus = 200, array $original = []): PropertyTranslationSynchronizer
    {
        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getOriginalEntityData')->willReturn($original);
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);

        $mapbox = new MockHttpClient(static function (string $method, string $url, array $options) use ($mapboxStatus): MockResponse {
            return new MockResponse(json_encode(['features' => [['properties' => ['context' => [
                'place' => ['name' => 'ville-'.$options['query']['language']],
                'country' => ['name' => 'pays', 'country_code' => 'fr'],
            ]]]]], \JSON_THROW_ON_ERROR), ['http_code' => $mapboxStatus]);
        });

        $ai = new MockHttpClient(function (string $method, string $url, array $options) use ($aiStatus): MockResponse {
            $payload = json_decode($options['body'], true, flags: \JSON_THROW_ON_ERROR);
            preg_match('/values into (\w+)\./', $payload['input'][0]['content'], $matches);
            $this->translatedInto[] = $matches[1];
            $source = json_decode($payload['input'][1]['content'], true, flags: \JSON_THROW_ON_ERROR);
            $text = json_encode(array_map(static fn (string $value): string => $value.' ['.$matches[1].']', $source), \JSON_THROW_ON_ERROR);

            return new MockResponse(
                json_encode(['output' => [['content' => [['text' => $text]]]]], \JSON_THROW_ON_ERROR),
                ['http_code' => $aiStatus]
            );
        });

        return new PropertyTranslationSynchronizer(
            $entityManager,
            new MapboxAddressTranslator($mapbox, 'token', new NullLogger()),
            new PropertyTextTranslator($ai, new NullLogger(), 'key'),
            new CountryNameResolver(),
            self::LOCALES,
        );
    }
}
