<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\AiPassEntryType;
use App\Exception\DescriptionNotFromAiException;
use App\Exception\LinkUnclassifiedException;

/**
 * Relecture d'un lien déjà complété, demandée par Claude Code : reclasser une erreur nette, réécrire une description
 * de l'IA. Rien n'est annoncé, et chaque opération s'inscrit au journal du passage.
 */
final readonly class AiLinkReviser
{
    /** Reclassements et réécritures confondus : une page piégée ne fait pas réviser tout Radar en un passage. */
    public const int MAX_REVISIONS_PER_PASS = 50;

    public function __construct(
        private LinkReviser $reviser,
        private AiLinkCurator $curator,
        private AiPassJournal $journal,
    ) {}

    /**
     * Remplace les catégories d'un lien déjà classé, y compris celles posées par un membre.
     *
     * @param list<string> $categoryNames une à trois catégories, existantes ou à créer (sans équipe)
     *
     * @return bool `true` si le lien a été reclassé
     */
    public function reclassify(AiPass $pass, Link $link, array $categoryNames): bool
    {
        AiPassJournal::assertRunning($pass);
        $label = AiLinkCurator::label($link);
        if (self::capReached($pass)) {
            return $this->skip($pass, $label, self::capMessage());
        }

        $proposal = AiLinkProposal::replacing($categoryNames, null);
        $names = $proposal->categoryNames;
        $error = $proposal->invalidity();
        if ([] === $names || null !== $error) {
            return $this->fail($pass, $label, $error ?? 'Aucune catégorie proposée.');
        }

        if (self::sameNames(self::names($link), $names)) {
            return $this->skip($pass, $label, 'Catégories inchangées.');
        }

        try {
            $before = $this->reviser->reclassifyByAi(
                $link,
                $names,
                /**
                 * @param list<string> $proposed
                 *
                 * @return list<Category>
                 */
                fn(array $proposed): array => $this->curator->resolveCategories($pass, $proposed),
            );
        } catch (LinkUnclassifiedException) {
            return $this->skip($pass, $label, 'Lien à classer : classify_link le classe et l\'annonce.');
        }

        $detail = \sprintf('%s → %s', implode(', ', $before), implode(', ', self::names($link)));
        $this->journal->record($pass, AiPassEntryType::Reclassified, $label, $detail);

        return true;
    }

    /**
     * Réécrit une description que l'IA avait posée ; celle de la page ou d'un membre reste intacte.
     *
     * @return bool `true` si la description a été réécrite
     */
    public function redescribe(AiPass $pass, Link $link, string $description): bool
    {
        AiPassJournal::assertRunning($pass);
        $label = AiLinkCurator::label($link);
        if (self::capReached($pass)) {
            return $this->skip($pass, $label, self::capMessage());
        }

        $proposal = AiLinkProposal::replacing([], $description);
        $description = $proposal->description;
        $error = $proposal->invalidity();
        if (null === $description || null !== $error) {
            return $this->fail($pass, $label, $error ?? 'Description vide.');
        }

        if ($description === $link->getDescription()) {
            return $this->skip($pass, $label, 'Description inchangée.');
        }

        try {
            $before = $this->reviser->redescribeByAi($link, $description);
        } catch (DescriptionNotFromAiException $exception) {
            return $this->skip($pass, $label, $exception->getMessage());
        }

        $detail = \sprintf('%s (remplace : %s)', $description, $before);
        $this->journal->record($pass, AiPassEntryType::Redescribed, $label, $detail);

        return true;
    }

    private static function capReached(AiPass $pass): bool
    {
        return (
            ($pass->countEntries(AiPassEntryType::Reclassified) + $pass->countEntries(AiPassEntryType::Redescribed))
            >= self::MAX_REVISIONS_PER_PASS
        );
    }

    private static function capMessage(): string
    {
        return \sprintf(
            'Plafond de %d révisions par passage atteint : à proposer plus tard.',
            self::MAX_REVISIONS_PER_PASS,
        );
    }

    /** @return list<string> */
    private static function names(Link $link): array
    {
        return array_map(
            static fn(Category $category): string => $category->getName(),
            $link->getCategories()->getValues(),
        );
    }

    /**
     * @param list<string> $current
     * @param list<string> $proposed
     */
    private static function sameNames(array $current, array $proposed): bool
    {
        $current = array_map(mb_strtolower(...), $current);
        $proposed = array_map(mb_strtolower(...), $proposed);
        sort($current);
        sort($proposed);

        return $current === $proposed;
    }

    private function fail(AiPass $pass, string $label, string $reason): false
    {
        $this->journal->record($pass, AiPassEntryType::Failure, $label, $reason);

        return false;
    }

    private function skip(AiPass $pass, string $label, string $reason): false
    {
        $this->journal->record($pass, AiPassEntryType::Skipped, $label, $reason);

        return false;
    }
}
