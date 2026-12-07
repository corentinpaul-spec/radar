<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\LinkLike;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LinkLike>
 */
class LinkLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LinkLike::class);
    }

    /**
     * @param list<int> $linkIds
     *
     * @return list<int> ceux de ces liens que le membre aime, en une requête pour toute une page
     */
    public function findLikedLinkIds(User $member, array $linkIds): array
    {
        if ([] === $linkIds) {
            return [];
        }

        /** @var list<int|string> $ids */
        $ids = $this
            ->createQueryBuilder('k')
            ->select('IDENTITY(k.link)')
            ->where('k.likedBy = :member AND k.link IN (:links)')
            ->setParameter('member', $member)
            ->setParameter('links', $linkIds)
            ->getQuery()
            ->getSingleColumnResult();

        return array_map(intval(...), $ids);
    }
}
