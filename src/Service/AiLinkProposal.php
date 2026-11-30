<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Link;
use App\Form\Model\LinkSubmission;

/**
 * Proposition de l'IA réduite à ce qui manque au lien : des catégories seulement s'il est « à classer », une
 * description seulement s'il n'en a pas. Noms et description sont nettoyés, puis contrôlés.
 */
final readonly class AiLinkProposal
{
    public const int DESCRIPTION_MAX_LENGTH = 280;
    public const int CATEGORY_NAME_MAX_LENGTH = 60;

    /**
     * @param list<string> $categoryNames
     */
    private function __construct(
        public array $categoryNames,
        public ?string $description,
    ) {}

    /** @param list<string> $categoryNames */
    public static function for(Link $link, array $categoryNames, ?string $description): self
    {
        return self::replacing(
            $link->isUnclassified() ? $categoryNames : [],
            null === $link->getDescription() ? $description : null,
        );
    }

    /**
     * Proposition prise telle quelle, sans regarder ce que le lien porte déjà : reclassement ou réécriture.
     *
     * @param list<string> $categoryNames
     */
    public static function replacing(array $categoryNames, ?string $description): self
    {
        $names = [];
        foreach ($categoryNames as $name) {
            $name = trim($name);
            if ('' !== $name) {
                $names[mb_strtolower($name)] = $name;
            }
        }

        $description = trim($description ?? '');

        return new self(array_values($names), '' === $description ? null : $description);
    }

    public function isEmpty(): bool
    {
        return [] === $this->categoryNames && null === $this->description;
    }

    /** Raison du refus, `null` si la proposition peut s'appliquer. */
    public function invalidity(): ?string
    {
        if (\count($this->categoryNames) > LinkSubmission::MAX_CATEGORIES) {
            return \sprintf('%d catégories proposées : trois au plus.', \count($this->categoryNames));
        }

        foreach ($this->categoryNames as $name) {
            if (mb_strlen($name) > self::CATEGORY_NAME_MAX_LENGTH) {
                return \sprintf('Nom de catégorie de plus de %d caractères.', self::CATEGORY_NAME_MAX_LENGTH);
            }
        }

        if (null !== $this->description && mb_strlen($this->description) > self::DESCRIPTION_MAX_LENGTH) {
            return \sprintf('Description de plus de %d caractères.', self::DESCRIPTION_MAX_LENGTH);
        }

        return null;
    }
}
