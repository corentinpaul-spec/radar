<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\DescriptionOrigin;
use App\Exception\DescriptionNotFromAiException;
use App\Exception\LinkUnclassifiedException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Relecture par l'IA d'un lien déjà complété, sous son verrou : reclassement et réécriture de sa propre description.
 * Rien n'est annoncé : l'annonce ne suit que le premier classement (`LinkClassifier`).
 */
final readonly class LinkReviser
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
        private ClockInterface $clock,
    ) {}

    /**
     * Reclassement par l'IA d'un lien déjà classé, relu sous son verrou : ses catégories sont remplacées, sans
     * annonce. Les catégories ne sont résolues (et créées) qu'une fois le lien vérifié, sous le verrou du référentiel.
     *
     * @param non-empty-list<string>                 $categoryNames
     * @param \Closure(list<string>): list<Category> $resolveCategories crée au besoin les catégories proposées
     *
     * @return list<string> noms des catégories que le lien portait avant
     *
     * @throws LinkUnclassifiedException quand le lien est à classer : son premier classement passe par l'annonce
     */
    public function reclassifyByAi(Link $link, array $categoryNames, \Closure $resolveCategories): array
    {
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            if ($link->isUnclassified()) {
                throw new LinkUnclassifiedException();
            }

            $before = array_map(
                static fn(Category $category): string => $category->getName(),
                $link->getCategories()->getValues(),
            );
            $categoriesLock = $this->locks->acquireCategories();
            try {
                $categories = $resolveCategories($categoryNames);
                if ([] === $categories) {
                    throw new \LogicException('Un reclassement pose au moins une catégorie.');
                }

                $link->reclassifyByAi($categories, $this->clock->now());
                $this->entityManager->flush();
            } finally {
                $categoriesLock->release();
            }

            return $before;
        } catch (\Throwable $exception) {
            if ($this->entityManager->isOpen()) {
                $this->entityManager->refresh($link);
            }

            throw $exception;
        } finally {
            $lock->release();
        }
    }

    /**
     * Réécriture par l'IA de sa propre description, relue sous le verrou du lien, sans annonce.
     *
     * @return string description remplacée
     *
     * @throws DescriptionNotFromAiException quand la description vient de la page ou d'un membre
     */
    public function redescribeByAi(Link $link, string $description): string
    {
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            $before = $link->getDescription();
            if (null === $before || DescriptionOrigin::Ai !== $link->getDescriptionOrigin()) {
                throw new DescriptionNotFromAiException();
            }

            $link->redescribeByAi($description);
            $this->entityManager->flush();

            return $before;
        } finally {
            $lock->release();
        }
    }
}
