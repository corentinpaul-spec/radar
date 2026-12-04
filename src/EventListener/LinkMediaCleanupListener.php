<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Link;
use App\Repository\LinkRepository;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Un lien supprimé emporte son image d'aperçu et sa favicon, sauf si un autre lien les utilise encore : les fichiers
 * sont nommés d'après l'URL de l'image, partagés entre les liens qui la citent. Le bandeau Chat part avec l'annonce.
 */
#[AsEntityListener(event: Events::postRemove, entity: Link::class)]
final readonly class LinkMediaCleanupListener
{
    public function __construct(
        private LinkRepository $linkRepository,
        #[Autowire(service: 'media.storage')]
        private FilesystemOperator $mediaStorage,
        private LoggerInterface $logger,
    ) {}

    public function postRemove(Link $link): void
    {
        // Une image d'aperçu (`previews/…`) n'est jamais une favicon (`favicons/…`) : chacune se cherche dans sa colonne.
        $paths = array_filter(['imagePath' => $link->getImagePath(), 'faviconPath' => $link->getFaviconPath()]);
        foreach ($paths as $column => $path) {
            if ($this->linkRepository->count([$column => $path]) > 0) {
                continue;
            }

            try {
                $this->mediaStorage->delete($path);
            } catch (FilesystemException $exception) {
                $this->logger->error('Visuel non supprimé ({path}) : {message}', [
                    'path' => $path,
                    'message' => $exception->getMessage(),
                ]);
            }
        }
    }
}
