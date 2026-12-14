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

namespace App\Entity;

use App\Repository\HomeSlideRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Carte du slider « Achetez. Louez. Partout. » de l'accueil, propre à un pays et
 * composée dans le builder du back-office (fond PC / mobile et calques traduits).
 */
#[ORM\Entity(repositoryClass: HomeSlideRepository::class)]
#[ORM\Index(name: 'idx_home_slide_country_row', columns: ['country', 'slide_row', 'position'])]
class HomeSlide
{
    /** Rangée du haut : grandes cartes. */
    public const string ROW_TOP = 'top';

    /** Rangée du bas : petites cartes. */
    public const string ROW_BOTTOM = 'bottom';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Pays de l'URL publique, en minuscules (« fr », « ma »). */
    #[ORM\Column(length: 2)]
    private string $country = 'fr';

    /** self::ROW_TOP ou self::ROW_BOTTOM. */
    #[ORM\Column(name: 'slide_row', length: 10)]
    private string $row = self::ROW_TOP;

    #[ORM\Column]
    private int $position = 0;

    /** Nom affiché dans le back-office uniquement. */
    #[ORM\Column(length: 120)]
    private string $name = '';

    #[ORM\Column]
    private bool $active = true;

    /** Page Discover du journal ouverte par le bouton (ex. « living_in »). */
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $linkPage = null;

    /** Adresse libre, utilisée lorsqu'aucune page Discover n'est choisie. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $linkUrl = null;

    /**
     * Composition normalisée par App\Service\HomeSlider\SlideContentNormalizer.
     *
     * @var array<string, mixed>
     */
    #[ORM\Column(type: Types::JSON)]
    private array $content = [];

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getRow(): string
    {
        return $this->row;
    }

    public function setRow(string $row): static
    {
        $this->row = $row;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function isActive(): bool
    {
        return $this->active;
    }

    public function setActive(bool $active): static
    {
        $this->active = $active;

        return $this;
    }

    public function getLinkPage(): ?string
    {
        return $this->linkPage;
    }

    public function setLinkPage(?string $linkPage): static
    {
        $this->linkPage = $linkPage;

        return $this;
    }

    public function getLinkUrl(): ?string
    {
        return $this->linkUrl;
    }

    public function setLinkUrl(?string $linkUrl): static
    {
        $this->linkUrl = $linkUrl;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContent(): array
    {
        return $this->content;
    }

    /**
     * @param array<string, mixed> $content
     */
    public function setContent(array $content): static
    {
        $this->content = $content;

        return $this;
    }
}
