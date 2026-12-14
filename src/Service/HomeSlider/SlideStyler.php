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

/**
 * Traduit les réglages du builder en styles inline.
 *
 * Même calcul, côté navigateur, dans public/js/admin-home-slider-builder.js
 * (boxStyle / contentStyle / backgroundStyle) : toute évolution doit être faite des deux côtés.
 */
final class SlideStyler
{
    private const array FLEX = [
        'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end',
        'top' => 'flex-start', 'middle' => 'center', 'bottom' => 'flex-end',
    ];

    /**
     * Cadre d'un calque : position, taille, alignement.
     *
     * @param array<string, mixed> $frame
     */
    public function box(array $frame): string
    {
        return $this->css([
            'position' => 'absolute',
            'left' => $frame['x'].'px',
            'top' => $frame['y'].'px',
            'width' => $frame['w'].'px',
            'height' => $frame['h'].'px',
            'display' => 'flex',
            'flex-direction' => 'column',
            'align-items' => self::FLEX[$frame['align']],
            'justify-content' => self::FLEX[$frame['valign']],
            'opacity' => 100 === $frame['opacity'] ? '' : (string) ($frame['opacity'] / 100),
            'transform' => 0 === $frame['rotate'] ? '' : 'rotate('.$frame['rotate'].'deg)',
        ]);
    }

    /**
     * Contenu d'un calque : texte, image, forme ou bouton.
     *
     * @param array<string, mixed> $frame
     */
    public function content(string $type, array $frame): string
    {
        $styles = [
            'background' => $frame['background'],
            'border-radius' => 0 === $frame['radius'] ? '' : $frame['radius'].'px',
            'text' === $type ? 'text-shadow' : 'box-shadow' => $frame['shadow'],
        ];

        if (\in_array($type, ['text', 'button'], true)) {
            $styles += [
                'max-width' => 'text' === $type ? '100%' : '',
                'padding' => $frame['paddingY'].'px '.$frame['paddingX'].'px',
                'color' => $frame['color'],
                'font-size' => $frame['fontSize'].'px',
                'font-weight' => (string) $frame['fontWeight'],
                'font-style' => $frame['italic'] ? 'italic' : '',
                'line-height' => $frame['lineHeight'].'px',
                'letter-spacing' => 0 === $frame['letterSpacing'] ? '' : $frame['letterSpacing'].'px',
                'text-transform' => $frame['uppercase'] ? 'uppercase' : '',
                'text-align' => $frame['align'],
            ];
        } else {
            $styles += ['display' => 'block', 'width' => '100%', 'height' => '100%'];
        }

        if ('button' === $type) {
            $styles += [
                'display' => 'inline-flex',
                'align-items' => 'center',
                'gap' => '6px',
                'white-space' => 'nowrap',
                'text-decoration' => 'none',
            ];
        }

        if ('image' === $type) {
            $styles['object-fit'] = $frame['fit'];
        }

        return $this->css($styles).('' === $frame['css'] ? '' : $frame['css'].';');
    }

    /**
     * Image de fond de la carte.
     *
     * @param array<string, mixed> $background
     */
    public function backgroundImage(array $background): string
    {
        return $this->css([
            'position' => 'absolute',
            'inset' => '0',
            'width' => '100%',
            'height' => '100%',
            'object-fit' => $background['fit'],
            'object-position' => $background['posX'].'% '.$background['posY'].'%',
        ]);
    }

    /**
     * @param array<string, string> $styles
     */
    private function css(array $styles): string
    {
        $css = '';

        foreach ($styles as $property => $value) {
            if ('' !== $value) {
                $css .= $property.':'.$value.';';
            }
        }

        return $css;
    }
}
