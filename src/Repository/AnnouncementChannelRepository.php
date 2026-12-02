<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AnnouncementChannel;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AnnouncementChannel>
 */
class AnnouncementChannelRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AnnouncementChannel::class);
    }

    /** @return list<AnnouncementChannel> */
    public function findAllOrderedByName(): array
    {
        return $this->findBy([], ['name' => 'ASC']);
    }

    public function findOneByName(string $name): ?AnnouncementChannel
    {
        return $this->findOneBy(['name' => $name]);
    }

    public function save(AnnouncementChannel $channel): void
    {
        $this->getEntityManager()->persist($channel);
        $this->getEntityManager()->flush();
    }

    public function remove(AnnouncementChannel $channel): void
    {
        $this->getEntityManager()->remove($channel);
        $this->getEntityManager()->flush();
    }
}
