<?php

declare(strict_types=1);

namespace App\Repository;

use App\Ai\CategorySummary;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\PreviewStatus;
use App\Search\LinkFilter;

/** Requêtes des passages de l'IA : liens à compléter ou à relire, liens d'une catégorie, titres d'exemple par catégorie. */
final readonly class AiLinkRepository
{
    public function __construct(
        private LinkRepository $linkRepository,
    ) {}

    /**
     * Liens que l'IA peut compléter : à classer, sans description ou jamais examinés pour la famille « skill », aperçu
     * terminé (l'IA décrit après la page, jamais à sa place). Les liens à classer ou sans description passent d'abord,
     * pour que le rattrapage de la famille « skill » ne retarde aucun classement. Puis les liens jamais tentés, ceux
     * tentés il y a le plus longtemps, les plus récents d'abord à égalité : un lien que l'IA ne sait pas compléter ne
     * bloque pas les autres. Catégories chargées.
     *
     * @return list<Link>
     */
    public function findEligible(int $limit, int $offset = 0): array
    {
        /** @var list<Link> $links */
        $links = $this->linkRepository
            ->createQueryBuilder('l')
            ->addSelect(
                'CASE WHEN l.categories IS EMPTY OR l.description IS NULL THEN 0 ELSE 1 END AS HIDDEN completion',
            )
            ->where('l.previewStatus != :pending')
            ->andWhere('l.categories IS EMPTY OR l.description IS NULL OR l.skillOrigin IS NULL')
            ->setParameter('pending', PreviewStatus::Pending)
            ->orderBy('completion', 'ASC')
            ->addOrderBy('l.aiAttemptedAt', 'ASC')
            ->addOrderBy('l.postedAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->withCategories($links);
    }

    /**
     * Liens répondant aux filtres du fil, les plus récents d'abord, pour la relecture par Claude Code. Catégories chargées.
     *
     * @return list<Link>
     */
    public function findFilteredPage(LinkFilter $filter, int $limit, int $offset): array
    {
        /** @var list<Link> $links */
        $links = $this->linkRepository
            ->filtered($filter)
            ->orderBy('l.postedAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $this->withCategories($links);
    }

    /**
     * Note l'envoi à l'IA, pour que les liens qu'elle manque cèdent leur tour.
     *
     * @param list<Link> $links
     */
    public function markAttempted(array $links, \DateTimeImmutable $attemptedAt): void
    {
        foreach ($links as $link) {
            $link->markAiAttempted($attemptedAt);
            $this->linkRepository->save($link);
        }
    }

    public function find(int $id): ?Link
    {
        return $this->linkRepository->find($id);
    }

    /** @return list<Link> */
    public function findByCategory(Category $category): array
    {
        /** @var list<Link> */
        return $this->linkRepository
            ->createQueryBuilder('l')
            ->join('l.categories', 'c', 'WITH', 'c = :category')
            ->setParameter('category', $category)
            ->orderBy('l.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Catégories telles que la mise en cohérence les voit : nom, nombre de liens, titres des liens les plus récents.
     *
     * @param non-empty-list<Category> $categories
     *
     * @return non-empty-list<CategorySummary>
     */
    public function summarize(array $categories, int $titlesPerCategory): array
    {
        $counts = [];
        foreach ($this->linkRepository->countByCategory() as $row) {
            $counts[$row['id']] = $row['linkCount'];
        }

        $titles = $this->findRecentTitlesByCategory($titlesPerCategory);

        return array_map(static function (Category $category) use ($counts, $titles): CategorySummary {
            $id = (int) $category->getId();

            return new CategorySummary($id, $category->getName(), $counts[$id] ?? 0, $titles[$id] ?? []);
        }, $categories);
    }

    /**
     * Charge les catégories des liens en une requête, sans fausser la pagination par une jointure.
     *
     * @param list<Link> $links
     *
     * @return list<Link>
     */
    private function withCategories(array $links): array
    {
        if ([] !== $links) {
            $this->linkRepository
                ->createQueryBuilder('l')
                ->select('l', 'c')
                ->leftJoin('l.categories', 'c')
                ->where('l IN (:links)')
                ->setParameter('links', $links)
                ->getQuery()
                ->getResult();
        }

        return $links;
    }

    /** @return array<int, list<string>> titres des liens les plus récents, par identifiant de catégorie */
    private function findRecentTitlesByCategory(int $perCategory): array
    {
        /** @var list<array{categoryId: int|string, title: string}> $rows */
        $rows = $this->linkRepository
            ->createQueryBuilder('l')
            ->select('c.id AS categoryId', 'l.title')
            ->join('l.categories', 'c')
            ->where('l.title IS NOT NULL')
            ->orderBy('l.postedAt', 'DESC')
            ->addOrderBy('l.id', 'DESC')
            ->getQuery()
            ->getArrayResult();

        $titles = [];
        foreach ($rows as $row) {
            $categoryId = (int) $row['categoryId'];
            $titles[$categoryId] ??= [];
            if (\count($titles[$categoryId]) < $perCategory) {
                $titles[$categoryId][] = $row['title'];
            }
        }

        return $titles;
    }
}
