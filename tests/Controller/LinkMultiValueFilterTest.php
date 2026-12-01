<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\Type\Team;
use Symfony\Component\DomCrawler\Crawler;

/** Filtres du fil à plusieurs valeurs : les valeurs d'un filtre s'additionnent, chaque pastille ajoute ou retire la sienne. */
final class LinkMultiValueFilterTest extends LinkWebTestCase
{
    public function testValuesOfOneFilterAddUpAndEachChipTogglesItsValue(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $name = 'Cumul ' . $run;
        $id = $this->createCategory($name);
        $this->submit($client, ['url' => 'https://github.com/acme/' . $run, 'categories' => [$id]]);
        $this->submit($client, ['url' => 'https://example.com/' . $run, 'categories' => [$id]]);
        $this->submit($client, [
            'url' => 'https://x.com/acme/status/' . random_int(1, PHP_INT_MAX),
            'categories' => [$id],
        ]);

        $crawler = $client->request('GET', sprintf('/categories/%d?type[]=github&type[]=article', $id));

        self::assertSelectorCount(2, '[data-test="link-card"]');
        self::assertSelectorTextSame('h1', $name . ' › Dépôts GitHub + Articles');
        self::assertSame(
            ['Dépôts GitHub', 'Articles'],
            $crawler
                ->filter('[data-test="filter-type"][aria-current="true"] [data-test="filter-label"]')
                ->each(static fn(Crawler $node): string => $node->text()),
        );
        self::assertSame(
            sprintf('/categories/%d?type[0]=article', $id),
            $this->chipHref($crawler, 'filter-type', 'Dépôts GitHub'),
        );
        self::assertSame(
            sprintf('/categories/%d?type[0]=github&type[1]=article&type[2]=x', $id),
            $this->chipHref($crawler, 'filter-type', 'Posts X'),
        );
        self::assertSame(sprintf('/categories/%d', $id), $this->chipHref($crawler, 'filter-type', 'Tous'));
    }

    public function testTeamsAddUp(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $this->submit($client, [
            'url' => 'https://example.com/produit-' . $run,
            'categories' => [$this->teamCategory('Produit ' . $run, Team::Product)],
        ]);
        $this->submit($client, [
            'url' => 'https://example.com/qa-' . $run,
            'categories' => [$this->teamCategory('QA ' . $run, Team::Qa)],
        ]);

        $client->request('GET', '/?team[]=produit&team[]=qa&q=' . $run);

        self::assertSelectorCount(2, '[data-test="link-card"]');
        self::assertSelectorTextSame('h1', 'Produit + QA');
    }

    public function testSeveralCategoriesGoThroughTheFeed(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $first = $this->createCategory('Multi a ' . $run);
        $second = $this->createCategory('Multi b ' . $run);
        $this->submit($client, ['url' => 'https://example.com/a-' . $run, 'categories' => [$first]]);
        $this->submit($client, ['url' => 'https://example.com/b-' . $run, 'categories' => [$first, $second]]);
        $this->submit($client, ['url' => 'https://example.com/c-' . $run, 'categories' => [$second]]);

        $crawler = $client->request('GET', sprintf('/categories/%d', $first));
        self::assertSame(
            sprintf('/?categorie[0]=%d&categorie[1]=%d', $first, $second),
            $this->chipHref($crawler, 'filter-category', 'Multi b ' . $run),
        );

        $crawler = $client->request('GET', sprintf('/?categorie[]=%d&categorie[]=%d', $first, $second));

        self::assertSelectorCount(3, '[data-test="link-card"]');
        self::assertSelectorTextSame('h1', sprintf('Multi a %1$s + Multi b %1$s', $run));
        self::assertSelectorNotExists('[data-test="filter-unclassified"]');
        self::assertSame(
            sprintf('/categories/%d', $second),
            $this->chipHref($crawler, 'filter-category', 'Multi a ' . $run),
        );
    }

    public function testUnknownCategoryIsNotFound(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/?categorie[]=999999999');

        self::assertResponseStatusCodeSame(404);
    }

    public function testSingleValueAddressesRedirectToTheListForm(): void
    {
        $client = $this->loggedClient();
        $category = $this->createCategory('Ancienne adresse ' . uniqid());

        $client->request('GET', '/?q=agent&type=github&team=qa');
        self::assertResponseRedirects('/?q=agent&type%5B0%5D=github&team%5B0%5D=qa', 301);

        $client->request('GET', sprintf('/categories/%d?famille=skill', $category));
        self::assertResponseRedirects(sprintf('/categories/%d?famille%%5B0%%5D=skill', $category), 301);
    }
}
