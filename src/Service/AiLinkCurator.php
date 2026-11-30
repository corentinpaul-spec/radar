<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\PreviewStatus;
use App\Exception\LinkAlreadyClassifiedException;
use App\Exception\LinkAlreadyDescribedException;

/**
 * Applique à un lien ce que l'IA propose (passage de Radar ou Claude Code par MCP) : combler ce qui manque, sans
 * jamais écraser un membre, et inscrire chaque opération au journal du passage.
 */
final readonly class AiLinkCurator
{
    public function __construct(
        private LinkClassifier $classifier,
        private CategoryResolver $categoryResolver,
        private AiPassJournal $journal,
        private LinkSkillMarker $skillMarker,
    ) {}

    /**
     * Classe un lien « à classer » et le décrit s'il n'a pas de description, en un seul geste sous son verrou.
     * Les catégories sont ignorées pour un lien déjà classé, la description pour un lien déjà décrit.
     *
     * @param list<string> $categoryNames catégories existantes ou à créer (sans équipe)
     *
     * @return bool `true` si le lien a été modifié
     */
    public function complete(AiPass $pass, Link $link, array $categoryNames, ?string $description): bool
    {
        AiPassJournal::assertRunning($pass);
        $label = self::label($link);
        if (PreviewStatus::Pending === $link->getPreviewStatus()) {
            return $this->skip($pass, $label, 'Aperçu en cours : le lien sera repris plus tard.');
        }

        $proposal = AiLinkProposal::for($link, $categoryNames, $description);
        $error = $proposal->invalidity();
        if (null !== $error) {
            $this->journal->record($pass, AiPassEntryType::Failure, $label, $error);

            return false;
        }

        if ($proposal->isEmpty()) {
            return $this->skip($pass, $label, 'Rien à compléter : le lien est classé et décrit.');
        }

        $description = $proposal->description;
        try {
            $categories = $this->classifier->classifyByAi(
                $link,
                $proposal->categoryNames,
                $description,
                /**
                 * @param list<string> $names
                 *
                 * @return list<Category>
                 */
                fn(array $names): array => $this->resolveCategories($pass, $names),
            );
        } catch (LinkAlreadyClassifiedException|LinkAlreadyDescribedException $exception) {
            return $this->skip($pass, $label, $exception->getMessage() . ' Un membre a la priorité.');
        }

        if (null !== $description) {
            $this->journal->record($pass, AiPassEntryType::Described, $label, $description);
        }

        if ([] !== $categories) {
            $names = array_map(static fn(Category $category): string => $category->getName(), $categories);
            $this->journal->record($pass, AiPassEntryType::Classified, $label, implode(', ', $names));
        }

        return true;
    }

    /**
     * Famille « skill » proposée par l'IA : jamais sur un lien qu'un membre a tranché.
     *
     * @return bool `true` si le lien a été modifié
     */
    public function markSkill(AiPass $pass, Link $link, bool $skill): bool
    {
        return $this->skillMarker->markByAi($pass, $link, $skill);
    }

    public static function label(Link $link): string
    {
        return $link->getTitle() ?? $link->getUrl();
    }

    private function skip(AiPass $pass, string $label, string $reason): false
    {
        $this->journal->record($pass, AiPassEntryType::Skipped, $label, $reason);

        return false;
    }

    /**
     * Catégories proposées, existantes ou créées sans équipe : chaque création s'inscrit au journal du passage.
     *
     * @param list<string> $names
     *
     * @return list<Category>
     */
    public function resolveCategories(AiPass $pass, array $names): array
    {
        $categories = [];
        foreach ($this->categoryResolver->resolveAll($names, null) as $resolved) {
            if ($resolved['created']) {
                $this->journal->record($pass, AiPassEntryType::CategoryCreated, $resolved['category']->getName(), null);
            }

            $categories[] = $resolved['category'];
        }

        return $categories;
    }
}
