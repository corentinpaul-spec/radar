<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AnnouncementChannel;
use App\Entity\AnnouncementRule;
use App\Enum\Type\AnnouncementTarget;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AnnouncementRule>
 */
class AnnouncementRuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AnnouncementRule::class);
    }

    public function findChannelFor(AnnouncementTarget $target): ?AnnouncementChannel
    {
        return $this->findOneBy(['target' => $target])?->getChannel();
    }

    /** @return array<string, AnnouncementRule> indexées par valeur de cible */
    public function findAllIndexedByTarget(): array
    {
        $rules = [];
        foreach ($this->findAll() as $rule) {
            $rules[$rule->getTarget()->value] = $rule;
        }

        return $rules;
    }

    /** @return list<AnnouncementTarget> cibles qui mènent à ce channel, dans l'ordre des cibles */
    public function findTargetsUsing(AnnouncementChannel $channel): array
    {
        $used = array_map(static fn(AnnouncementRule $rule): AnnouncementTarget => $rule->getTarget(), $this->findBy([
            'channel' => $channel,
        ]));

        return array_values(array_filter(AnnouncementTarget::cases(), static fn(AnnouncementTarget $target): bool => \in_array(
            $target,
            $used,
            strict: true,
        )));
    }

    public function persist(AnnouncementRule $rule): void
    {
        $this->getEntityManager()->persist($rule);
    }

    public function delete(AnnouncementRule $rule): void
    {
        $this->getEntityManager()->remove($rule);
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
