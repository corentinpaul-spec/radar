<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Link;
use App\Entity\Source;
use App\Enum\Type\SourceType;
use App\Enum\Type\Team;
use App\Repository\CategoryRepository;
use App\Repository\UserRepository;
use App\Service\Preview\LinkPreview;
use App\Service\UserManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Liste d'administration des liens. La base de test est partagée : chaque test marque ses liens d'un jeton unique
 * dans leur adresse et filtre la liste sur ce jeton (`q`).
 */
abstract class AdminLinkListWebTestCase extends AdminLinkWebTestCase
{
    protected function marker(): string
    {
        return uniqid('adm');
    }

    /**
     * @param array{
     *     seeded?: bool,
     *     followed?: bool,
     *     announcedAt?: string,
     *     title?: string,
     *     description?: string,
     *     unclassified?: bool,
     *     failed?: bool,
     *     type?: SourceType,
     *     postedAt?: string,
     * } $state
     */
    protected function listed(string $marker, array $state = []): Link
    {
        $url = sprintf('https://example.com/%s/%s', $marker, uniqid());
        $categories = $this->service(CategoryRepository::class)->findAllOrderedByName();
        $link = new Link(
            $url,
            $url,
            array_slice($categories, offset: 0, length: $state['unclassified'] ?? false ? 0 : 1),
            $this->service(UserRepository::class)->findOneByEmail('marie@example.com') ?? self::fail('Compte absent.'),
            new \DateTimeImmutable($state['postedAt'] ?? 'now'),
            $state['type'] ?? SourceType::Article,
            seeded: $state['seeded'] ?? false,
            source: $state['followed'] ?? false ? $this->source() : null,
        );

        $this->preview($link, $state);
        if (array_key_exists('announcedAt', $state)) {
            $link->markAnnounced(new \DateTimeImmutable($state['announcedAt']));
        }

        $this->service(EntityManagerInterface::class)->persist($link);
        $this->service(EntityManagerInterface::class)->flush();

        return $link;
    }

    protected function statusAdminClient(?KernelBrowser $client = null): KernelBrowser
    {
        $client ??= self::createClient();
        $users = $this->service(UserManager::class);
        $admin = $users->create(
            uniqid('admin-statut-') . '@example.com',
            'mot-de-passe-statut',
            Team::Development,
            true,
        );
        // Admin installé : son mot de passe provisoire est déjà remplacé.
        $users->changeOwnPassword($admin, 'mot-de-passe-statut');
        $client->loginUser($admin);

        return $client;
    }

    protected function memberClient(?KernelBrowser $client = null): KernelBrowser
    {
        $client ??= self::createClient();
        $client->loginUser(
            $this->service(UserRepository::class)->findOneByEmail('marie@example.com') ?? self::fail('Compte absent.'),
        );

        return $client;
    }

    /** @return list<int> identifiants des lignes affichées, dans l'ordre */
    protected function rowIds(Crawler $crawler): array
    {
        return array_values(array_map(
            static fn(string $id): int => (int) $id,
            $crawler
                ->filter('[data-test="admin-link-row"]')
                ->each(static fn(Crawler $row): string => (string) $row->attr('data-link-id')),
        ));
    }

    protected function row(Crawler $crawler, Link $link): Crawler
    {
        return $crawler->filter(sprintf('[data-test="admin-link-row"][data-link-id="%d"]', (int) $link->getId()));
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    protected function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    /**
     * Un aperçu réussi n'est jamais rétrogradé : l'échec se pose sur un lien encore en attente.
     *
     * @param array{
     *     seeded?: bool,
     *     followed?: bool,
     *     announcedAt?: string,
     *     title?: string,
     *     description?: string,
     *     unclassified?: bool,
     *     failed?: bool,
     *     type?: SourceType,
     *     postedAt?: string,
     * } $state
     */
    private function preview(Link $link, array $state): void
    {
        if ($state['failed'] ?? false) {
            $link->markPreviewUnavailable(new \DateTimeImmutable());

            return;
        }

        $link->applyPreview(
            new LinkPreview(title: $state['title'] ?? null, description: $state['description'] ?? null),
            null,
            null,
            new \DateTimeImmutable(),
        );
    }

    private function source(): Source
    {
        $source = new Source('https://example.com/feed/' . uniqid(), 'Flux de test', [], new \DateTimeImmutable());
        $this->service(EntityManagerInterface::class)->persist($source);

        return $source;
    }
}
