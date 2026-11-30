<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AiPass;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassStatus;
use App\Enum\Type\AiPassTrigger;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AiPass>
 */
class AiPassRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AiPass::class);
    }

    /**
     * Passages de Radar (planifiés ou manuels) en attente ou en cours ; un passage MCP ne bloque jamais Radar.
     *
     * @return list<AiPass>
     */
    public function findOpenRadarPasses(): array
    {
        /** @var list<AiPass> */
        return $this
            ->createQueryBuilder('p')
            ->where('p.status IN (:statuses)')
            ->andWhere('p.trigger IN (:triggers)')
            ->setParameter('statuses', [AiPassStatus::Queued, AiPassStatus::Running])
            ->setParameter('triggers', [AiPassTrigger::Scheduled, AiPassTrigger::Manual])
            ->orderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<AiPass> */
    public function findLatest(int $limit): array
    {
        /** @var list<AiPass> */
        return $this
            ->createQueryBuilder('p')
            ->orderBy('p.startedAt', 'DESC')
            ->addOrderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** Opérations d'un type inscrites au journal depuis `$since`, tous passages confondus. */
    public function countEntriesSince(AiPassEntryType $type, \DateTimeImmutable $since): int
    {
        /** @var list<AiPass> $passes */
        $passes = $this
            ->createQueryBuilder('p')
            ->where('p.lastActivityAt >= :since')
            ->setParameter('since', $since)
            ->getQuery()
            ->getResult();

        $count = 0;
        foreach ($passes as $pass) {
            foreach ($pass->getEntries() as $entry) {
                $count += (int) ($type->value === $entry['type'] && new \DateTimeImmutable($entry['at']) >= $since);
            }
        }

        return $count;
    }

    public function save(AiPass $pass): void
    {
        $this->getEntityManager()->persist($pass);
        $this->getEntityManager()->flush();
    }
}
