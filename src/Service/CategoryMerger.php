<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Repository\AiLinkRepository;
use App\Repository\CategoryRepository;
use App\Repository\SourceRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Fusion de deux catégories : les liens et les sources suivies de la catégorie absorbée passent dans la cible,
 * qui garde son équipe ou, sans équipe, hérite de celle de l'absorbée. La catégorie absorbée disparaît.
 */
final readonly class CategoryMerger
{
    public function __construct(
        private AiLinkRepository $linkRepository,
        private SourceRepository $sourceRepository,
        private CategoryRepository $categoryRepository,
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
    ) {}

    /** @return int nombre de liens déplacés */
    public function merge(Category $absorbed, Category $target): int
    {
        if ($absorbed === $target) {
            throw new \LogicException('Une catégorie ne se fusionne pas avec elle-même.');
        }

        $lock = $this->locks->acquireCategories();
        try {
            return $this->transfer($absorbed, $target);
        } finally {
            $lock->release();
        }
    }

    private function transfer(Category $absorbed, Category $target): int
    {
        return $this->entityManager->wrapInTransaction(function () use ($absorbed, $target): int {
            $links = $this->linkRepository->findByCategory($absorbed);
            foreach ($links as $link) {
                $link->replaceCategory($absorbed, $target);
            }

            foreach ($this->sourceRepository->findByCategory($absorbed) as $source) {
                $source->replaceCategory($absorbed, $target);
            }

            if (null === $target->getTeam()) {
                $target->setTeam($absorbed->getTeam());
            }

            $this->entityManager->flush();
            $this->categoryRepository->remove($absorbed);

            return \count($links);
        });
    }
}
