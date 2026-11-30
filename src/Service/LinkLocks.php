<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Link;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\LockInterface;

/**
 * Verrou par lien, partagé par le web (classement) et le worker (fin de l'aperçu) : chacun relit le lien sous le
 * verrou avant de décider de l'annonce, pour qu'un lien à classer soit annoncé une fois, ni zéro ni deux.
 */
final readonly class LinkLocks
{
    public function __construct(
        private LockFactory $lockFactory,
    ) {}

    public function acquire(Link $link): LockInterface
    {
        $lock = $this->lockFactory->createLock('link-' . (string) $link->getId());
        $lock->acquire(blocking: true);

        return $lock;
    }

    /**
     * Verrou du référentiel de catégories : une fusion supprime la catégorie absorbée, et les clés étrangères SQLite
     * sont inactives. Sans lui, un classement concurrent pourrait poser la catégorie absorbée juste avant sa
     * suppression et laisser une liaison orpheline. À prendre après le verrou d'un lien, jamais avant.
     */
    public function acquireCategories(): LockInterface
    {
        $lock = $this->lockFactory->createLock('categories');
        $lock->acquire(blocking: true);

        return $lock;
    }
}
