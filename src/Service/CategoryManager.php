<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Enum\Type\Team;
use App\Exception\CategoryNameTakenException;
use App\Exception\CategoryNotEmptyException;
use App\Repository\AiLinkRepository;
use App\Repository\CategoryRepository;
use App\Repository\SourceRepository;

final readonly class CategoryManager
{
    public function __construct(
        private CategoryRepository $categoryRepository,
        private AiLinkRepository $linkRepository,
        private SourceRepository $sourceRepository,
        private LinkLocks $locks,
    ) {}

    /**
     * Renomme avec une majuscule initiale, comme à la création. Un nom déjà porté par une autre catégorie (casse
     * ignorée) est refusé ; changer la seule casse de la catégorie elle-même reste possible.
     *
     * @throws CategoryNameTakenException
     */
    public function rename(Category $category, string $name): void
    {
        $name = mb_ucfirst(trim($name));
        $key = mb_strtolower($name);
        foreach ($this->categoryRepository->findAllOrderedByName() as $other) {
            if ($other->getId() !== $category->getId() && mb_strtolower($other->getName()) === $key) {
                throw new CategoryNameTakenException();
            }
        }

        $category->setName($name);
        $this->categoryRepository->save($category);
    }

    /**
     * Supprime une catégorie qui ne porte plus ni lien ni source suivie, vérifié sous le verrou du référentiel : un
     * classement concurrent ne peut pas la poser juste avant sa disparition.
     *
     * @throws CategoryNotEmptyException
     */
    public function remove(Category $category): void
    {
        $lock = $this->locks->acquireCategories();
        try {
            $links = \count($this->linkRepository->findByCategory($category));
            $sources = \count($this->sourceRepository->findByCategory($category));
            if ($links > 0 || $sources > 0) {
                throw new CategoryNotEmptyException($links, $sources);
            }

            $this->categoryRepository->remove($category);
        } finally {
            $lock->release();
        }
    }

    public function changeTeam(Category $category, ?Team $team): void
    {
        $category->setTeam($team);
        $this->categoryRepository->save($category);
    }
}
