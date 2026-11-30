<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Exception\CategoryLimitException;
use App\Exception\LinkAlreadyClassifiedException;
use App\Exception\LinkAlreadyDescribedException;
use App\Form\Model\LinkSubmission;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/** Pose de catégories sur un lien existant, sous son verrou : le premier classement d'un lien à classer l'annonce. */
final readonly class LinkClassifier
{
    public function __construct(
        private LinkManager $linkManager,
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
        private ClockInterface $clock,
    ) {}

    /**
     * Premier classement d'un lien partagé depuis l'app iPhone, arrivé sans catégorie.
     *
     * @param iterable<Category> $categories
     *
     * @throws LinkAlreadyClassifiedException quand un autre membre l'a classé entre-temps : rien n'est modifié
     * @throws CategoryLimitException quand plus de trois catégories sont choisies : rien n'est modifié
     */
    public function classify(Link $link, iterable $categories): void
    {
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            if (!$link->isUnclassified()) {
                throw new LinkAlreadyClassifiedException();
            }

            $this->completeUnderCategoriesLock($link, $categories);
        } finally {
            $lock->release();
        }
    }

    /**
     * Complément des catégories d'un doublon (formulaire d'ajout, extension) ; vaut premier classement s'il était à classer.
     *
     * @param iterable<Category> $categories
     *
     * @throws CategoryLimitException quand le lien dépasserait trois catégories : rien n'est modifié
     */
    public function complete(Link $link, iterable $categories): void
    {
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            $this->completeUnderCategoriesLock($link, $categories);
        } finally {
            $lock->release();
        }
    }

    /**
     * Complément par l'IA d'un lien relu sous son verrou. Les catégories ne sont résolues (et créées) qu'une fois le
     * lien vérifié, sous le verrou du référentiel. La description passe avant les catégories, pour que l'annonce du
     * premier classement la porte. Un membre qui a classé ou décrit le lien entre-temps a la priorité : rien n'est
     * alors modifié, ni le lien ni le référentiel.
     *
     * @param list<string>                                   $categoryNames     vide pour seulement décrire un lien déjà classé
     * @param string|null                                    $description       `null` pour seulement classer un lien déjà décrit
     * @param \Closure(list<string>): list<Category>          $resolveCategories crée au besoin les catégories proposées
     *
     * @return list<Category> catégories posées, vide pour une simple description
     *
     * @throws LinkAlreadyClassifiedException quand des catégories visent un lien classé entre-temps
     * @throws LinkAlreadyDescribedException quand une description vise un lien décrit entre-temps
     */
    public function classifyByAi(
        Link $link,
        array $categoryNames,
        ?string $description,
        \Closure $resolveCategories,
    ): array {
        if (\count($categoryNames) > LinkSubmission::MAX_CATEGORIES) {
            throw new \LogicException('L\'IA pose au plus trois catégories : l\'appelant les a déjà comptées.');
        }

        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            if ([] !== $categoryNames && !$link->isUnclassified()) {
                throw new LinkAlreadyClassifiedException();
            }

            if (null !== $description && null !== $link->getDescription()) {
                throw new LinkAlreadyDescribedException();
            }

            return $this->applyAi($link, $categoryNames, $description, $resolveCategories);
        } catch (\Throwable $exception) {
            // Rien de ce qui a été posé en mémoire ne doit partir au prochain flush (journal du passage compris).
            if ($this->entityManager->isOpen()) {
                $this->entityManager->refresh($link);
            }

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param list<string>                          $categoryNames
     * @param \Closure(list<string>): list<Category> $resolveCategories
     *
     * @return list<Category>
     */
    private function applyAi(Link $link, array $categoryNames, ?string $description, \Closure $resolveCategories): array
    {
        if ([] === $categoryNames) {
            if (null !== $description) {
                $link->describeByAi($description);
            }

            $this->entityManager->flush();

            return [];
        }

        $categoriesLock = $this->locks->acquireCategories();
        try {
            $categories = $resolveCategories($categoryNames);
            if (null !== $description) {
                $link->describeByAi($description);
            }

            $link->markClassifiedByAi($this->clock->now());
            $this->linkManager->complete($link, $categories);

            return $categories;
        } finally {
            $categoriesLock->release();
        }
    }

    /** @param iterable<Category> $categories */
    private function completeUnderCategoriesLock(Link $link, iterable $categories): void
    {
        $categoriesLock = $this->locks->acquireCategories();
        try {
            $this->linkManager->complete($link, $categories);
        } finally {
            $categoriesLock->release();
        }
    }
}
