<?php

declare(strict_types=1);

namespace App\Service;

use App\Repository\AdminLinkRepository;

/** Suppression d'une sélection de liens par l'admin permanent, lien par lien comme depuis sa carte. */
final readonly class LinkBulkRemover
{
    public function __construct(
        private AdminLinkRepository $adminLinkRepository,
        private LinkManager $linkManager,
    ) {}

    /**
     * Un identifiant disparu entre-temps, supprimé depuis sa carte par exemple, est ignoré.
     *
     * @param list<int> $ids
     *
     * @return int nombre de liens réellement supprimés
     */
    public function remove(array $ids): int
    {
        $links = $this->adminLinkRepository->findByIds($ids);
        foreach ($links as $link) {
            $this->linkManager->remove($link);
        }

        return count($links);
    }
}
