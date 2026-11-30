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

/** Filtre Famille du fil (Flux RSS, Skills IA, Autres), cumulé aux autres filtres. */
final class LinkFamilyFilterTest extends LinkWebTestCase
{
    public function testRssFamilyKeepsSourceLinksWhoseTypeIsStillTheirPlatform(): void
    {
        $client = $this->loggedClient();

        $crawler = $client->request('GET', '/?famille=rss');

        self::assertGreaterThan(0, $crawler->filter('[data-test="link-card"]')->count());
        self::assertSame(['Source suivie'], array_values(array_unique($crawler
            ->filter('[data-test="link-type"]')
            ->each(static fn(Crawler $node): string => $node->text()))));
        self::assertNotContains('Sources suivies', $this->labels($crawler, 'filter-type'));

        $crawler = $client->request('GET', '/?famille=rss&type=article');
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
        $this->followedSkill($run, $id);
        $entityManager = $this->entityManager();
        $link = $entityManager->find(Link::class, $this->linkByUrl($repository)->getId());
        self::assertNotNull($link);
        $link->markSkill(true, SkillOrigin::Member);
        $entityManager->flush();

        $crawler = $client->request('GET', sprintf('/categories/%d?famille=skill', $id));

        self::assertSelectorCount(2, '[data-test="link-card"]');
        self::assertSelectorCount(2, '[data-test="link-card"] [data-test="link-skill"]');
        self::assertSame('3', $this->chipCount($crawler, 'filter-family', 'Toutes'));
        self::assertSame('1', $this->chipCount($crawler, 'filter-family', 'Flux RSS'));
        self::assertSame('2', $this->chipCount($crawler, 'filter-family', 'Skills IA'));
        self::assertSame('1', $this->chipCount($crawler, 'filter-family', 'Autres'));
        self::assertSame('1', $this->chipCount($crawler, 'filter-type', 'Dépôts GitHub'));
        self::assertSame(
            sprintf('/categories/%d?famille=skill&type=github', $id),
            $this->chip($crawler, 'filter-type', 'Dépôts GitHub')->attr('href'),
        );
        self::assertSelectorTextSame('h1', 'Familles ' . $run . ' › Skills IA');

        $client->request('GET', sprintf('/categories/%d?famille=skill&type=github', $id));
        self::assertSelectorCount(1, '[data-test="link-card"]');

        $client->request('GET', sprintf('/categories/%d?famille=autres', $id));
        self::assertSelectorCount(1, '[data-test="link-card"]');
        self::assertSelectorNotExists('[data-test="link-card"] [data-test="link-skill"]');

        $client->request('GET', sprintf('/?famille=rss&q=%s', $run));
        self::assertSelectorCount(1, '[data-test="link-card"]');
    }

    public function testFormerFollowedSourcesTypeRedirectsToTheRssFamily(): void
    {
        $client = $this->loggedClient();
        $category = $this->createCategory('Redirection ' . uniqid());

        $client->request('GET', '/?team=qa&type=rss');
        self::assertResponseRedirects('/?team=qa&famille=rss', 301);

        $client->request('GET', sprintf('/categories/%d?type=rss', $category));
        self::assertResponseRedirects(sprintf('/categories/%d?famille=rss', $category), 301);
    }

    public function testUnknownFamilyIsNotFound(): void
    {
        $client = $this->loggedClient();

        $client->request('GET', '/?famille=podcast');

        self::assertResponseStatusCodeSame(404);
    }

    /** Article d'une source suivie des fixtures, marqué skill par l'IA, dans la catégorie donnée. */
    private function followedSkill(string $run, int $categoryId): void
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
        $link->markSkill(true, SkillOrigin::Ai);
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
