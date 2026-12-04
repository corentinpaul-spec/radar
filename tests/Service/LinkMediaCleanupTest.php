<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Link;
use App\Enum\Type\SourceType;
use App\Repository\UserRepository;
use App\Service\LinkManager;
use App\Service\Preview\LinkPreview;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\FilesystemOperator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Les visuels sont nommés d'après l'URL de l'image : plusieurs liens peuvent partager un fichier. Supprimer un lien
 * retire ses visuels que plus aucun lien n'utilise.
 */
final class LinkMediaCleanupTest extends KernelTestCase
{
    public function testRemovedLinkTakesItsOwnVisualsAndLeavesSharedOnes(): void
    {
        $run = uniqid();
        $image = 'previews/' . hash('sha256', 'image-' . $run) . '.webp';
        $favicon = 'favicons/' . hash('sha256', 'favicon-' . $run) . '.png';
        $storage = $this->storage();
        $storage->write($image, 'image');
        $storage->write($favicon, 'favicon');
        $first = $this->link($image, $favicon);
        $second = $this->link(null, $favicon);

        $this->manager()->remove($first);

        self::assertFalse($storage->fileExists($image));
        self::assertTrue($storage->fileExists($favicon));

        $this->manager()->remove($second);

        self::assertFalse($storage->fileExists($favicon));
    }

    private function link(?string $imagePath, ?string $faviconPath): Link
    {
        $users = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $url = 'https://example.com/media/' . uniqid();
        $link = new Link(
            $url,
            $url,
            [],
            $users->findOneByEmail('marie@example.com') ?? self::fail('Compte absent.'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
        $link->applyPreview(
            new LinkPreview(title: 'Visuels ' . uniqid()),
            $imagePath,
            $faviconPath,
            new \DateTimeImmutable(),
        );
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->persist($link);
        $entityManager->flush();

        return $link;
    }

    private function manager(): LinkManager
    {
        $manager = self::getContainer()->get(LinkManager::class);
        self::assertInstanceOf(LinkManager::class, $manager);

        return $manager;
    }

    private function storage(): FilesystemOperator
    {
        $storage = self::getContainer()->get('media.storage');
        self::assertInstanceOf(FilesystemOperator::class, $storage);

        return $storage;
    }
}
