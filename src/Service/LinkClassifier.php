<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Exception\CategoryLimitException;
use App\Exception\LinkAlreadyClassifiedException;
use Doctrine\ORM\EntityManagerInterface;

/** Pose de catégories sur un lien existant, sous son verrou : le premier classement d'un lien à classer l'annonce. */
final readonly class LinkClassifier
{
    public function __construct(
        private LinkManager $linkManager,
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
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

            $this->linkManager->complete($link, $categories);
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
            $this->linkManager->complete($link, $categories);
        } finally {
            $lock->release();
        }
    }
}
