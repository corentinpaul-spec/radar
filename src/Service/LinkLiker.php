<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Link;
use App\Entity\LinkLike;
use App\Entity\User;
use App\Exception\OwnLinkLikeException;
use App\Repository\LinkLikeRepository;
use App\Repository\LinkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * « J'aime » d'un membre sur un lien : binaire, retirable, anonyme, refusé au posteur. Aimer deux fois ou retirer un vote
 * absent ne change rien. Le compteur du lien est recompté sous son verrou, pour que deux votes simultanés ne se perdent
 * pas.
 */
final readonly class LinkLiker
{
    public function __construct(
        private LinkRepository $linkRepository,
        private LinkLikeRepository $likeRepository,
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
        private ClockInterface $clock,
    ) {}

    public function like(Link $link, User $member): void
    {
        if ($link->getPostedBy()->getId() === $member->getId()) {
            throw new OwnLinkLikeException();
        }

        $this->update($link, $member, function (?LinkLike $like) use ($link, $member): void {
            if (null === $like) {
                $this->entityManager->persist(new LinkLike($link, $member, $this->clock->now()));
            }
        });
    }

    public function unlike(Link $link, User $member): void
    {
        $this->update($link, $member, function (?LinkLike $like): void {
            if (null !== $like) {
                $this->entityManager->remove($like);
            }
        });
    }

    /** @param \Closure(?LinkLike): void $change */
    private function update(Link $link, User $member, \Closure $change): void
    {
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            $change($this->likeRepository->findOneBy(['link' => $link, 'likedBy' => $member]));
            $this->entityManager->flush();
            $link->recountLikes($this->likeRepository->count(['link' => $link]));
            $this->linkRepository->save($link);
        } finally {
            $lock->release();
        }
    }
}
