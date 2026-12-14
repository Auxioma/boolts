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

namespace App\Service\HomeSlider;

use App\Entity\HomeSlide;
use App\Service\Intl\VisitorLocaleResolver;

/**
 * Met en forme et sécurise la composition d'une carte du slider de l'accueil.
 *
 * Tout ce qui vient du builder passe par ici avant l'enregistrement : clés connues
 * uniquement, nombres bornés, valeurs CSS sans url() ni caractère permettant de
 * sortir de l'attribut style, images limitées aux dossiers du slider.
 */
final class SlideContentNormalizer
{
    /** Taille de la carte, en px, pour chaque rangée (cf. .home-bt-partout-card dans home.css). */
    public const array CANVAS = [
        HomeSlide::ROW_TOP => ['desktop' => [629.333, 354], 'mobile' => [250, 450]],
        HomeSlide::ROW_BOTTOM => ['desktop' => [382.932, 215], 'mobile' => [188, 338]],
    ];

    public const array DEVICES = ['desktop', 'mobile'];

    public const array TYPES = ['text', 'image', 'shape', 'button'];

    /** Dossier public des images téléversées depuis le builder. */
    public const string UPLOAD_PATH = '/uploads/home-slider/';

    private const int MAX_LAYERS = 40;

    /** Réglages numériques d'un calque : [minimum, maximum, valeur par défaut]. */
    private const array NUMBERS = [
        'x' => [-1500, 1500, 0],
        'y' => [-1500, 1500, 0],
        'w' => [1, 3000, 200],
        'h' => [1, 3000, 40],
        'rotate' => [-360, 360, 0],
        'opacity' => [0, 100, 100],
        'fontSize' => [4, 300, 18],
        'fontWeight' => [300, 800, 600],
        'lineHeight' => [4, 400, 22],
        'letterSpacing' => [-20, 50, 0],
        'paddingX' => [0, 200, 0],
        'paddingY' => [0, 200, 0],
        'radius' => [0, 999, 0],
    ];

    private const array CHOICES = [
        'align' => ['left', 'center', 'right'],
        'valign' => ['top', 'middle', 'bottom'],
        'fit' => ['cover', 'contain', 'fill'],
    ];

    /**
     * @param array<array-key, mixed> $content
     *
     * @return array<string, mixed>
     */
    public function normalize(array $content): array
    {
        $normalized = ['background' => [], 'layers' => []];

        foreach (self::DEVICES as $device) {
            $normalized['background'][$device] = $this->background($this->sub($this->sub($content, 'background'), $device));
        }

        foreach (\array_slice($this->sub($content, 'layers'), 0, self::MAX_LAYERS) as $layer) {
            if (\is_array($layer) && \in_array($layer['type'] ?? null, self::TYPES, true)) {
                $normalized['layers'][] = $this->layer($layer);
            }
        }

        return $normalized;
    }

    /**
     * @param array<array-key, mixed> $background
     *
     * @return array<string, mixed>
     */
    private function background(array $background): array
    {
        return [
            'image' => $this->image($background['image'] ?? null),
            'css' => $this->cssValue($background['css'] ?? '#ffffff'),
            'fit' => $this->choice('fit', $background['fit'] ?? null),
            'posX' => $this->number($background['posX'] ?? null, 0, 100, 50),
            'posY' => $this->number($background['posY'] ?? null, 0, 100, 50),
        ];
    }

    /**
     * @param array<array-key, mixed> $layer
     *
     * @return array<string, mixed>
     */
    private function layer(array $layer): array
    {
        $normalized = [
            'type' => $layer['type'],
            'name' => mb_substr($this->string($layer['name'] ?? ''), 0, 80),
        ];

        if (\in_array($layer['type'], ['text', 'button'], true)) {
            $normalized['text'] = [];

            foreach (VisitorLocaleResolver::SUPPORTED as $locale) {
                $text = str_replace(["\r\n", "\r"], "\n", $this->string($this->sub($layer, 'text')[$locale] ?? ''));
                $normalized['text'][$locale] = mb_substr(mb_trim($text), 0, 500);
            }
        }

        if ('button' === $layer['type']) {
            $normalized['icon'] = (bool) ($layer['icon'] ?? true);
        }

        if ('image' === $layer['type']) {
            $normalized['src'] = $this->image($layer['src'] ?? null);
        }

        foreach (self::DEVICES as $device) {
            $normalized[$device] = $this->frame($this->sub($layer, $device));
        }

        return $normalized;
    }

    /**
     * @param array<array-key, mixed> $frame
     *
     * @return array<string, mixed>
     */
    private function frame(array $frame): array
    {
        $normalized = ['hidden' => (bool) ($frame['hidden'] ?? false)];

        foreach (self::NUMBERS as $key => [$min, $max, $default]) {
            $normalized[$key] = $this->number($frame[$key] ?? null, $min, $max, $default);
        }

        foreach (array_keys(self::CHOICES) as $key) {
            $normalized[$key] = $this->choice($key, $frame[$key] ?? null);
        }

        return $normalized + [
            'italic' => (bool) ($frame['italic'] ?? false),
            'uppercase' => (bool) ($frame['uppercase'] ?? false),
            'color' => $this->cssValue($frame['color'] ?? '#ffffff'),
            'background' => $this->cssValue($frame['background'] ?? ''),
            'shadow' => $this->cssValue($frame['shadow'] ?? ''),
            'css' => $this->declarations($this->string($frame['css'] ?? '')),
        ];
    }

    private function number(mixed $value, int $min, int $max, int $default): float|int
    {
        if (!is_numeric($value)) {
            return $default;
        }

        $number = round(max($min, min($max, (float) $value)), 2);

        return $number === floor($number) ? (int) $number : $number;
    }

    private function choice(string $key, mixed $value): string
    {
        return \in_array($value, self::CHOICES[$key], true) ? $value : self::CHOICES[$key][0];
    }

    /**
     * Valeur CSS simple : couleur, dégradé, ombre… Une valeur douteuse est vidée.
     */
    private function cssValue(mixed $value): string
    {
        $value = mb_trim($this->string($value));

        if (
            mb_strlen($value) > 600
            || 1 !== preg_match('~^[\w\s#%.,()+*/\'-]*$~u', $value)
            || 1 === preg_match('~url\s*\(|image-set|expression|/\*|\*/~i', $value)
        ) {
            return '';
        }

        return $value;
    }

    /**
     * Déclarations CSS libres (« propriété: valeur; … ») ; les lignes invalides sont retirées.
     */
    private function declarations(string $css): string
    {
        $declarations = [];

        foreach (explode(';', $css) as $declaration) {
            [$property, $value] = array_map(mb_trim(...), explode(':', $declaration, 2) + [1 => '']);

            if (1 === preg_match('/^-{0,2}[a-z][a-z-]*$/i', $property) && '' !== $value = $this->cssValue($value)) {
                $declarations[] = $property.': '.$value;
            }
        }

        return implode('; ', $declarations);
    }

    /**
     * Image du projet (assets/images/…) ou téléversée depuis le builder.
     */
    private function image(mixed $path): string
    {
        $path = $this->string($path);
        $pattern = '~^(images/(?:[\w-]+/)*|'.self::UPLOAD_PATH.')[\w-]+\.(?:jpe?g|png|webp|avif|svg)$~i';

        return 1 === preg_match($pattern, $path) ? $path : '';
    }

    private function string(mixed $value): string
    {
        return \is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    private function sub(array $data, string $key): array
    {
        return \is_array($data[$key] ?? null) ? $data[$key] : [];
    }
}
