<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Link;
use App\Enum\Type\AdminLinkSort;
use App\Enum\Type\LinkOrigin;
use App\Enum\Type\PreviewStatus;
use App\Search\AdminLinkFilter;
use App\Search\SearchQuery;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;

/** Requêtes de la liste d'administration des liens, réservée à l'admin permanent. */
final readonly class AdminLinkRepository
{
    public const int PER_PAGE = 50;

    public function __construct(
        private LinkRepository $linkRepository,
    ) {}

    /** @return WindowPage<Link> liens de toutes origines répondant aux filtres, chacun avec toutes ses catégories */
    public function findFiltered(AdminLinkFilter $filter, int $page = 1): WindowPage
    {
        $builder = $this->linkRepository
            ->createQueryBuilder('l')
            ->addSelect('u', 'c', 's')
            ->join('l.postedBy', 'u')
            ->leftJoin('l.source', 's')
            ->leftJoin('l.categories', 'c');

        $this->search($builder, SearchQuery::fromString($filter->q));
        $this->filter($builder, $filter);
        $this->sort($builder, $filter);

        /** @var OffsetPaginator<Link> $paginator */
        $paginator = new OffsetPaginator(fetchJoinCollection: true);

        return $paginator->paginate($builder, Window::fromPageNumberAndSize($page, self::PER_PAGE));
    }

    /**
     * @param list<int> $ids
     *
     * @return list<Link> liens encore présents parmi ces identifiants
     */
    public function findByIds(array $ids): array
    {
        return $this->linkRepository->findBy(['id' => $ids]);
    }

    /** Chaque mot doit se retrouver dans le titre ou l'adresse. */
    private function search(QueryBuilder $builder, SearchQuery $query): void
    {
        foreach ($query->words as $index => $word) {
            $parameter = 'word' . $index;
            $builder->andWhere(sprintf(
                "l.title LIKE :%1\$s ESCAPE '!' OR l.url LIKE :%1\$s ESCAPE '!'",
                $parameter,
            ))->setParameter($parameter, '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $word) . '%');
        }
    }

    /** Même règle que l'origine affichée : `LinkExtension::origin()`. */
    private const array ORIGIN_CONDITIONS = [
        LinkOrigin::Member->value => 'l.source IS NULL AND l.seeded = false',
        LinkOrigin::Followed->value => 'l.source IS NOT NULL',
        LinkOrigin::Seeded->value => 'l.seeded = true',
    ];

    private function filter(QueryBuilder $builder, AdminLinkFilter $filter): void
    {
        $conditions = [
            self::either($filter->announced, 'l.announcedAt IS NOT NULL', 'l.announcedAt IS NULL'),
            self::either($filter->described, 'l.description IS NOT NULL', 'l.description IS NULL'),
            self::either($filter->classified, 'l.categories IS NOT EMPTY', 'l.categories IS EMPTY'),
            self::ORIGIN_CONDITIONS[$filter->origin->value ?? ''] ?? null,
        ];
        foreach (array_filter($conditions) as $condition) {
            $builder->andWhere($condition);
        }

        $values = array_filter([
            'l.descriptionOrigin' => $filter->descriptionOrigin,
            'l.previewStatus' => $filter->previewFailed ? PreviewStatus::Unavailable : null,
            'l.sourceType' => $filter->sourceType,
        ]);
        $index = 0;
        foreach ($values as $field => $value) {
            $builder->andWhere(sprintf('%s = :value%d', $field, $index))->setParameter('value' . $index, $value);
            ++$index;
        }
    }

    private static function either(?bool $flag, string $whenTrue, string $whenFalse): ?string
    {
        if (null === $flag) {
            return null;
        }

        return $flag ? $whenTrue : $whenFalse;
    }

    private function sort(QueryBuilder $builder, AdminLinkFilter $filter): void
    {
        $direction = $filter->ascending ? 'ASC' : 'DESC';
        if (AdminLinkSort::Announced === $filter->sort) {
            // Jamais annoncés en fin quel que soit le sens : le DQL ne connaît pas NULLS LAST.
            $builder
                ->addSelect('CASE WHEN l.announcedAt IS NULL THEN 1 ELSE 0 END AS HIDDEN neverAnnounced')
                ->addOrderBy('neverAnnounced', 'ASC')
                ->addOrderBy('l.announcedAt', $direction);
        }

        $builder->addOrderBy('l.postedAt', $direction)->addOrderBy('l.id', $direction);
    }
}
