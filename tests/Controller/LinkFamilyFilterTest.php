<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Link;
use App\Entity\Source;
use App\Entity\User;
use App\Enum\Type\SkillOrigin;
use App\Enum\Type\SourceType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DomCrawler\Crawler;

/** Filtre Famille du fil (Flux RSS, Skills IA, Autres), cumulé aux autres filtres ; sans choix, tout sauf les flux RSS. */
final class LinkFamilyFilterTest extends LinkWebTestCase
{
    public function testRssFamilyKeepsSourceLinksWhoseTypeIsStillTheirPlatform(): void
    {
        $client = $this->loggedClient();

        $crawler = $client->request('GET', '/?famille[]=rss');

        self::assertGreaterThan(0, $crawler->filter('[data-test="link-card"]')->count());
        self::assertSame(['Source suivie'], array_values(array_unique($crawler
            ->filter('[data-test="link-type"]')
            ->each(static fn(Crawler $node): string => $node->text()))));
        self::assertNotContains('Sources suivies', $this->labels($crawler, 'filter-type'));

        $crawler = $client->request('GET', '/?famille[]=rss&type[]=article');
        self::assertGreaterThan(0, $crawler->filter('[data-test="link-card"]')->count());
    }

    public function testFamiliesFilterWithTheOtherFiltersAndALinkCanBeInTwoFamilies(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $id = $this->createCategory('Familles ' . $run);
        $repository = 'https://github.com/acme/skills-' . $run;
        $this->submit($client, ['url' => $repository, 'categories' => [$id]]);
        $this->submit($client, ['url' => 'https://example.com/' . $run, 'categories' => [$id]]);
        $this->followedArticle($run, $id, skill: true);
        $entityManager = $this->entityManager();
        $link = $entityManager->find(Link::class, $this->linkByUrl($repository)->getId());
        self::assertNotNull($link);
        $link->markSkill(true, SkillOrigin::Member);
        $entityManager->flush();

        $crawler = $client->request('GET', sprintf('/categories/%d?famille[]=skill', $id));

        self::assertSelectorCount(2, '[data-test="link-card"]');
        self::assertSelectorCount(2, '[data-test="link-card"] [data-test="link-skill"]');
        self::assertSame('3', $this->chipCount($crawler, 'filter-family', 'Toutes'));
        self::assertSame('1', $this->chipCount($crawler, 'filter-family', 'Flux RSS'));
        self::assertSame('2', $this->chipCount($crawler, 'filter-family', 'Skills IA'));
        self::assertSame('1', $this->chipCount($crawler, 'filter-family', 'Autres'));
        self::assertSame('1', $this->chipCount($crawler, 'filter-type', 'Dépôts GitHub'));
        self::assertSame(
            sprintf('/categories/%d?famille[0]=skill&type[0]=github', $id),
            urldecode((string) $this->chip($crawler, 'filter-type', 'Dépôts GitHub')->attr('href')),
        );
        self::assertSelectorTextSame('h1', 'Familles ' . $run . ' › Skills IA');

        $client->request('GET', sprintf('/categories/%d?famille[]=skill&type[]=github', $id));
        self::assertSelectorCount(1, '[data-test="link-card"]');

        $client->request('GET', sprintf('/categories/%d?famille[]=autres', $id));
        self::assertSelectorCount(1, '[data-test="link-card"]');
        self::assertSelectorNotExists('[data-test="link-card"] [data-test="link-skill"]');

        $client->request('GET', sprintf('/?famille[]=rss&q=%s', $run));
        self::assertSelectorCount(1, '[data-test="link-card"]');
    }

    public function testFormerFollowedSourcesTypeRedirectsToTheRssFamily(): void
    {
        $client = $this->loggedClient();
        $category = $this->createCategory('Redirection ' . uniqid());

        $client->request('GET', '/?team=qa&type=rss');
        self::assertResponseRedirects('/?team%5B0%5D=qa&famille%5B0%5D=rss', 301);

        $client->request('GET', sprintf('/categories/%d?type=rss', $category));
        self::assertResponseRedirects(sprintf('/categories/%d?famille%%5B0%%5D=rss', $category), 301);
    }

    public function testFeedShowsEverythingButRssLinksUntilAFamilyIsChosen(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $name = 'Défaut ' . $run;
        $id = $this->createCategory($name);
        $this->submit($client, ['url' => 'https://example.com/' . $run, 'categories' => [$id]]);
        $this->followedArticle($run . '-skill', $id, skill: true);
        $this->followedArticle($run . '-rss', $id, skill: false);
        $all = sprintf('/categories/%d?famille[0]=rss&famille[1]=skill&famille[2]=autres', $id);

        $crawler = $client->request('GET', sprintf('/categories/%d', $id));

        self::assertSelectorCount(2, '[data-test="link-card"]');
        self::assertSelectorTextSame('h1', $name);
        self::assertSame(
            ['Skills IA', 'Autres'],
            $crawler
                ->filter('[data-test="filter-family"][aria-current="true"] [data-test="filter-label"]')
                ->each(static fn(Crawler $node): string => $node->text()),
        );
        self::assertSame('3', $this->chipCount($crawler, 'filter-family', 'Toutes'));
        self::assertSame($all, $this->chipHref($crawler, 'filter-family', 'Toutes'));
        self::assertSame($all, $this->chipHref($crawler, 'filter-family', 'Flux RSS'));
        self::assertSame(
            sprintf('/categories/%d?famille[0]=skill', $id),
            $this->chipHref($crawler, 'filter-family', 'Autres'),
        );

        $crawler = $client->request('GET', $all);
        self::assertSelectorCount(3, '[data-test="link-card"]');
        self::assertSelectorTextSame('h1', $name);
        self::assertSelectorTextSame(
            '[data-test="filter-family"][aria-current="true"] [data-test="filter-label"]',
            'Toutes',
        );

        $crawler = $client->request('GET', sprintf('/categories/%d?famille[]=skill', $id));
        self::assertSelectorCount(1, '[data-test="link-card"]');
        self::assertSame(sprintf('/categories/%d', $id), $this->chipHref($crawler, 'filter-family', 'Autres'));
        self::assertSame(sprintf('/categories/%d', $id), $this->chipHref($crawler, 'filter-family', 'Skills IA'));
    }

    public function testSearchSignalsTheRssLinksItHides(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $id = $this->createCategory('Indice ' . $run);
        $this->submit($client, ['url' => 'https://example.com/' . $run, 'categories' => [$id]]);
        $this->followedArticle($run . '-rss', $id, skill: false);

        $crawler = $client->request('GET', '/?q=' . $run);

        self::assertSelectorCount(1, '[data-test="link-card"]');
        self::assertSelectorTextSame('[data-test="rss-hint"]', 'Voir aussi 1 lien des flux RSS');
        self::assertSame(
            sprintf('/?q=%s&famille[0]=rss&famille[1]=skill&famille[2]=autres', $run),
            urldecode((string) $crawler->filter('[data-test="rss-hint"]')->attr('href')),
        );

        $client->request('GET', '/?famille[]=skill&famille[]=autres&q=' . $run);
        self::assertSelectorNotExists('[data-test="rss-hint"]');
    }

    public function testRepeatedOrAllFamiliesAreNotCountedAsFilters(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/?famille[]=rss&famille[]=rss&famille[]=rss');
        self::assertSelectorTextSame('h1', 'Flux RSS');
        self::assertSelectorTextSame('[data-test="filters-open"]', 'Filtres · 1');
        self::assertSelectorTextSame(
            '[data-test="filter-family"][aria-current="true"] [data-test="filter-label"]',
            'Flux RSS',
        );

        $client->request('GET', '/?famille[]=rss&famille[]=skill&famille[]=autres');
        self::assertSelectorTextSame('h1', 'Tous les liens');
        self::assertSelectorTextSame('[data-test="filters-open"]', 'Filtres');
    }

    public function testUnknownFamilyIsNotFound(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/?famille[]=podcast');

        self::assertResponseStatusCodeSame(404);
    }

    /** Article d'une source suivie des fixtures, marqué skill par l'IA ou non, dans la catégorie donnée. */
    private function followedArticle(string $run, int $categoryId, bool $skill): void
    {
        $entityManager = $this->entityManager();
        $source = $entityManager->getRepository(Source::class)->findOneBy([]);
        self::assertNotNull($source);
        $category = $entityManager->find(Category::class, $categoryId);
        self::assertNotNull($category);
        $poster = $entityManager->getRepository(User::class)->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($poster);
        $url = 'https://blog.example.com/' . $run;
        $link = new Link(
            $url,
            $url,
            [$category],
            $poster,
            new \DateTimeImmutable(),
            SourceType::Article,
            source: $source,
        );
        $link->markSkill($skill, SkillOrigin::Ai);
        $entityManager->persist($link);
        $entityManager->flush();
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }

    private function chipCount(Crawler $crawler, string $row, string $label): string
    {
        return $this->chip($crawler, $row, $label)->filter('[data-test="filter-count"]')->text();
    }
}
