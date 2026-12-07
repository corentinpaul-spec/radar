<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\LinkRepository;
use App\Repository\UserRepository;
use App\Service\LinkLiker;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

/** Tri « Plus appréciés » : par nombre de « j'aime », le plus récent d'abord à égalité ; il se cumule aux filtres. */
final class LinkSortTest extends LinkWebTestCase
{
    public function testMostLikedComeFirstAndTheDefaultOrderStaysChronological(): void
    {
        [$client, $run, $category, [$first, $second, $third]] = $this->threeLinks();
        // Le premier lien posté a deux « j'aime », le deuxième un seul, le troisième aucun.
        $this->like($first, 'karim@example.com', 'marie@example.com');
        $this->like($second, 'karim@example.com');

        self::assertSame([$first, $second, $third], $this->cardIds($client->request('GET', '/?tri=liked&q=' . $run)));
        self::assertSame([$third, $second, $first], $this->cardIds($client->request('GET', '/?q=' . $run)));
        self::assertSame(
            [$first, $second, $third],
            $this->cardIds($client->request('GET', sprintf('/categories/%d?tri=liked', $category))),
        );
    }

    public function testEqualLikesKeepTheMostRecentFirst(): void
    {
        [$client, $run, , [$first, $second, $third]] = $this->threeLinks();
        $this->like($first, 'karim@example.com');
        $this->like($third, 'karim@example.com');

        self::assertSame([$third, $first, $second], $this->cardIds($client->request('GET', '/?tri=liked&q=' . $run)));
    }

    public function testFilterChipsKeepTheSortAndTheSortOptionsKeepTheFilters(): void
    {
        [$client, $run] = $this->threeLinks();

        $crawler = $client->request('GET', '/?tri=liked&type[]=article&q=' . $run);

        self::assertSelectorTextSame('[data-test="sort-option"][aria-current="true"]', 'Plus appréciés');
        self::assertSame(
            sprintf('/?q=%s&type[0]=article&type[1]=github&tri=liked', $run),
            $this->chipHref($crawler, 'filter-type', 'Dépôts GitHub'),
        );
        self::assertSame(
            sprintf('/?q=%s&type[0]=article', $run),
            urldecode((string) $crawler->filter('[data-test="sort-option"]')->first()->attr('href')),
        );
    }

    public function testUnknownSortIsNotFound(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/?tri=hasard');

        self::assertResponseStatusCodeSame(404);
    }

    /** @return array{KernelBrowser, string, int, array{int, int, int}} liens dans l'ordre d'ajout */
    private function threeLinks(): array
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $category = $this->createCategory('Tri ' . $run);
        $add = function (string $rank) use ($client, $run, $category): int {
            $url = sprintf('https://example.com/tri-%s-%s', $rank, $run);
            $this->submit($client, ['url' => $url, 'categories' => [$category]]);

            return (int) $this->linkByUrl($url)->getId();
        };

        return [$client, $run, $category, [$add('un'), $add('deux'), $add('trois')]];
    }

    private function like(int $id, string ...$emails): void
    {
        $liker = self::getContainer()->get(LinkLiker::class);
        self::assertInstanceOf(LinkLiker::class, $liker);
        $users = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $users);
        $links = self::getContainer()->get(LinkRepository::class);
        self::assertInstanceOf(LinkRepository::class, $links);
        $link = $links->find($id) ?? self::fail('Lien absent.');
        foreach ($emails as $email) {
            $liker->like($link, $users->findOneByEmail($email) ?? self::fail('Compte absent.'));
        }
    }

    /** @return list<int> identifiants des cartes, dans l'ordre affiché */
    private function cardIds(Crawler $crawler): array
    {
        self::assertResponseIsSuccessful();

        return $crawler
            ->filter('[data-test="link-list"] turbo-frame[id^="link-like-"]')
            ->each(static fn(Crawler $frame): int => (int) substr((string) $frame->attr('id'), offset: 10));
    }
}
