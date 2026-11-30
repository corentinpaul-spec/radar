<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\RefreshLinkPreview;
use App\Repository\LinkRepository;
use App\Service\LinkLocks;
use App\Service\Preview\LinkEnricher;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class RefreshLinkPreviewHandler
{
    public function __construct(
        private LinkRepository $linkRepository,
        private LinkEnricher $enricher,
        private EntityManagerInterface $entityManager,
        private LinkLocks $locks,
    ) {}

    public function __invoke(RefreshLinkPreview $message): void
    {
        $link = $this->linkRepository->find($message->linkId);
        if (null === $link) {
            return;
        }

        // Sous le verrou du lien et relu : une description posée par l'IA pendant la relance doit être vue par
        // `applyPreview()`, qui la conserve. L'aperçu est borné à 10 s, l'attente d'un classement concurrent aussi.
        $lock = $this->locks->acquire($link);
        try {
            $this->entityManager->refresh($link);
            $this->enricher->enrich($link);
            $this->entityManager->flush();
        } finally {
            $lock->release();
        }
    }
}
