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

use App\Repository\FaqRepository;
use Doctrine\ORM\Mapping as ORM;
use Knp\DoctrineBehaviors\Contract\Entity\TranslatableInterface;
use Knp\DoctrineBehaviors\Model\Translatable\TranslatableTrait;

/**
 * Question de FAQ des pages Aide du dashboard (utilisateurs ou agences),
 * question / réponse traduites via FaqTranslation.
 */
#[ORM\Entity(repositoryClass: FaqRepository::class)]
#[ORM\Index(name: 'idx_faq_audience_position', columns: ['audience', 'position'])]
class Faq implements TranslatableInterface
{
    use TranslatableTrait;

    public const string AUDIENCE_USER = 'user';
    public const string AUDIENCE_AGENCY = 'agency';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /** Public ciblé : self::AUDIENCE_USER ou self::AUDIENCE_AGENCY. */
    #[ORM\Column(length: 20)]
    private ?string $audience = null;

    /** Ordre d'affichage dans la FAQ. */
    #[ORM\Column]
    private int $position = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAudience(): ?string
    {
        return $this->audience;
    }

    public function setAudience(string $audience): static
    {
        $this->audience = $audience;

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

    public function getQuestion(): ?string
    {
        return $this->translate()->getQuestion();
    }

    public function setQuestion(string $question): static
    {
        $this->translate()->setQuestion($question);

        return $this;
    }

    public function getAnswer(): ?string
    {
        return $this->translate()->getAnswer();
    }

    public function setAnswer(string $answer): static
    {
        $this->translate()->setAnswer($answer);

        return $this;
    }
}
