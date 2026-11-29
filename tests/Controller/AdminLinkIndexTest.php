<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\Type\DescriptionOrigin;
use App\Enum\Type\SourceType;
use PHPUnit\Framework\Attributes\DataProvider;

final class AdminLinkIndexTest extends AdminLinkListWebTestCase
{
    public function testRowShowsEveryIndicator(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $described = $this->listed($token, [
            'title' => 'Lien décrit',
            'description' => 'Une description',
            'announcedAt' => '2026-11-20 10:00',
            'postedAt' => '2026-11-18 10:00',
        ]);
        $bare = $this->listed($token, ['unclassified' => true, 'failed' => true, 'type' => SourceType::GitHub]);

        $crawler = $client->request('GET', '/admin/liens?q=' . $token);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('[data-test="admin-link-total"]', '2 liens');
        $row = $this->row($crawler, $described);
        self::assertSame('Lien décrit', $row->filter('[data-test="admin-link-row-title"]')->text());
        self::assertSame(
            sprintf('/liens/%d', (int) $described->getId()),
            $row->filter('[data-test="admin-link-row-title"]')->attr('href'),
        );
        self::assertSame('Article', $row->filter('[data-test="admin-link-row-type"]')->text());
        self::assertSame('marie', $row->filter('[data-test="admin-link-row-poster"]')->text());
        self::assertSame('18/11/2026', $row->filter('[data-test="admin-link-row-added"]')->text());
        self::assertSame('Annoncé le 20/11/2026', $row->filter('[data-test="admin-link-row-announced"]')->text());
        self::assertSame('Description · Page', $row->filter('[data-test="admin-link-row-description"]')->text());
        self::assertSame('Sans contexte', $row->filter('[data-test="admin-link-row-context"]')->text());
        self::assertSame('Membre', $row->filter('[data-test="admin-link-row-origin"]')->text());
        self::assertSame('Aperçu réussi', $row->filter('[data-test="admin-link-row-preview"]')->text());

        $row = $this->row($crawler, $bare);
        self::assertSame('Dépôt GitHub', $row->filter('[data-test="admin-link-row-type"]')->text());
        self::assertSame('À classer', $row->filter('[data-test="admin-link-row-categories"]')->text());
        self::assertSame('Jamais annoncé', $row->filter('[data-test="admin-link-row-announced"]')->text());
        self::assertSame('Sans description', $row->filter('[data-test="admin-link-row-description"]')->text());
        self::assertSame('Aperçu en échec', $row->filter('[data-test="admin-link-row-preview"]')->text());
    }

    public function testFollowedAndSeededLinksShowTheirOrigin(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $followed = $this->listed($token, ['followed' => true]);
        $seeded = $this->listed($token, ['seeded' => true, 'postedAt' => '2025-03-04 10:00']);

        $crawler = $client->request('GET', '/admin/liens?q=' . $token);

        $row = $this->row($crawler, $followed);
        self::assertSame('Source suivie', $row->filter('[data-test="admin-link-row-origin"]')->text());
        self::assertSame('Flux de test', $row->filter('[data-test="admin-link-row-poster"]')->text());
        $row = $this->row($crawler, $seeded);
        self::assertSame('Reprise de l\'historique', $row->filter('[data-test="admin-link-row-origin"]')->text());
        self::assertSame('04/03/2025', $row->filter('[data-test="admin-link-row-added"]')->text());
    }

    /** @return iterable<string, array{string, list<'announced'|'bare'|'unclassified'|'followed'|'seeded'>}> */
    public static function filters(): iterable
    {
        yield 'jamais annoncé' => ['annonce=0', ['bare', 'unclassified', 'followed', 'seeded']];
        yield 'annoncé' => ['annonce=1', ['announced']];
        yield 'à classer' => ['classe=0', ['unclassified']];
        yield 'sans description' => ['description=0', ['bare', 'unclassified', 'followed', 'seeded']];
        yield 'avec description' => ['description=1', ['announced']];
        yield 'provenance page' => ['provenance=page', ['announced']];
        yield 'provenance IA' => ['provenance=ai', []];
        yield 'source suivie' => ['origine=source', ['followed']];
        yield 'reprise' => ['origine=reprise', ['seeded']];
        yield 'membre' => ['origine=membre', ['announced', 'bare', 'unclassified']];
        yield 'aperçu en échec' => ['echec=1', ['bare']];
        yield 'type de source' => ['type=youtube', ['unclassified']];
        yield 'deux filtres cumulés' => ['annonce=0&origine=source', ['followed']];
    }

    /** @param list<'announced'|'bare'|'unclassified'|'followed'|'seeded'> $expected */
    #[DataProvider('filters')]
    public function testEachFilterKeepsOnlyMatchingLinks(string $query, array $expected): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $links = [
            'announced' => $this->listed($token, ['description' => 'Décrit', 'announcedAt' => '-1 day']),
            'bare' => $this->listed($token, ['failed' => true]),
            'unclassified' => $this->listed($token, ['unclassified' => true, 'type' => SourceType::YouTube]),
            'followed' => $this->listed($token, ['followed' => true]),
            'seeded' => $this->listed($token, ['seeded' => true]),
        ];

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s&%s', $token, $query));

        self::assertResponseIsSuccessful();
        $expectedIds = [];
        foreach ($expected as $name) {
            $expectedIds[] = (int) ($links[$name] ?? self::fail(sprintf('Lien « %s » absent.', $name)))->getId();
        }

        $actual = $this->rowIds($crawler);
        sort($expectedIds);
        sort($actual);
        self::assertSame($expectedIds, $actual);
    }

    public function testFilterOffersEveryDescriptionOrigin(): void
    {
        $client = $this->loggedClient();

        $crawler = $client->request('GET', '/admin/liens');

        foreach (DescriptionOrigin::cases() as $origin) {
            self::assertCount(
                1,
                $crawler->filter(sprintf(
                    '[data-test="admin-link-filter-provenance"] option[value="%s"]',
                    $origin->value,
                )),
            );
        }
    }

    public function testSearchLooksAtTitleAndAddressOnly(): void
    {
        $client = $this->loggedClient();
        $token = $this->marker();
        $word = uniqid('mot');
        $byTitle = $this->listed($token, ['title' => 'Titre ' . $word]);
        $this->listed($token, ['title' => 'Autre', 'description' => 'Description ' . $word]);

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s', $word));
        self::assertSame([(int) $byTitle->getId()], $this->rowIds($crawler));

        $crawler = $client->request('GET', sprintf('/admin/liens?q=%s', $token));
        self::assertCount(2, $this->rowIds($crawler));
    }

    public function testListOffersNoPosterFilterNorSort(): void
    {
        $client = $this->loggedClient();

        $crawler = $client->request('GET', '/admin/liens');

        self::assertCount(0, $crawler->filter('[data-test="admin-link-filters"] [name*="post"]'));
        self::assertCount(0, $crawler->filter('[data-test="admin-link-filter-tri"] option[value*="post"]'));
    }

    public function testUnknownFilterValueAnswersNotFound(): void
    {
        $client = $this->loggedClient();

        foreach (['annonce=peut-etre', 'origine=inconnue', 'tri=posteur', 'provenance=robot'] as $query) {
            $client->request('GET', '/admin/liens?' . $query);
            self::assertResponseStatusCodeSame(404);
        }
    }
}
