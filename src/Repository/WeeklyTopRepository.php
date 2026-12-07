<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Link;
use App\Entity\WeeklyTop;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WeeklyTop>
 */
class WeeklyTopRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WeeklyTop::class);
    }

    /**
     * Liens postés dans la fenêtre et aimés au moins une fois, hors reprise de l'historique Chat. À égalité, le premier
     * posté passe devant.
     *
     * @return list<Link>
     */
    public function findTopLinks(\DateTimeImmutable $from, \DateTimeImmutable $to, int $limit): array
    {
        /** @var list<Link> */
        return $this
            ->getEntityManager()
            ->createQueryBuilder()
            ->select('l')
            ->from(Link::class, 'l')
            ->where('l.seeded = false AND l.likeCount > 0 AND l.postedAt >= :from AND l.postedAt < :to')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->orderBy('l.likeCount', 'DESC')
            ->addOrderBy('l.postedAt', 'ASC')
            ->addOrderBy('l.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Inscrit la semaine, ou renvoie `false` si elle l'est déjà. Insertion DBAL : une violation d'unicité levée par
     * l'ORM fermerait l'EntityManager du worker.
     */
    public function reserve(\DateTimeImmutable $weekStart, \DateTimeImmutable $sentAt, int $linkCount): bool
    {
        try {
            $this
                ->getEntityManager()
                ->getConnection()
                ->insert(
                    'weekly_top',
                    ['week_start' => $weekStart, 'sent_at' => $sentAt, 'link_count' => $linkCount],
                    types: ['week_start' => Types::DATE_IMMUTABLE, 'sent_at' => Types::DATETIME_IMMUTABLE],
                );
        } catch (UniqueConstraintViolationException) {
            return false;
        }

        return true;
    }
}
