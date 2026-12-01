<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\Team;
use App\Repository\CategoryRepository;
use App\Repository\LinkRepository;
use App\Repository\UserRepository;
use App\Service\CategoryResolver;
use App\Service\LinkUrlAnalyzer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Parcours d'ajout de lien en tant que membre connecté, sur les fixtures de test.
 */
abstract class LinkWebTestCase extends WebTestCase
{
    /** Carte la plus récente du fil d'accueil. */
    protected const string FIRST_CARD = '[data-test="link-list"] > :first-child [data-test="link-card"]';

    protected function loggedClient(): KernelBrowser
    {
        $client = self::createClient();
        $repository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $user = $repository->findOneBy(['email' => 'admin@example.com']);
        self::assertNotNull($user);
        $client->loginUser($user);

        return $client;
    }

    /** @param array<string, mixed> $values */
    protected function submit(
        KernelBrowser $client,
        array $values,
        string $path = '/liens/ajouter',
        string $form = 'link',
    ): void {
        $crawler = $client->request('GET', $path);
        $token = $crawler->filter(sprintf('input[name="%s[_token]"]', $form))->attr('value');

        $client->request('POST', $path, [$form => [...$values, '_token' => $token]]);
    }

    protected function linkByUrl(string $url): Link
    {
        $links = self::getContainer()->get(LinkRepository::class);
        self::assertInstanceOf(LinkRepository::class, $links);
        $analyzer = self::getContainer()->get(LinkUrlAnalyzer::class);
        self::assertInstanceOf(LinkUrlAnalyzer::class, $analyzer);
        $link = $links->findOneByNormalizedUrl($analyzer->normalize($url));
        self::assertNotNull($link);

        return $link;
    }

    /** Catégorie créée comme depuis le formulaire (majuscule initiale), à appeler une fois le client créé. */
    protected function createCategory(string $name): int
    {
        $resolver = self::getContainer()->get(CategoryResolver::class);
        self::assertInstanceOf(CategoryResolver::class, $resolver);

        return (int) $resolver->resolve($name, null)->getId();
    }

    protected function categoryId(string $name): int
    {
        $repository = self::getContainer()->get(CategoryRepository::class);
        self::assertInstanceOf(CategoryRepository::class, $repository);
        foreach ($repository->findAllOrderedByName() as $category) {
            if ($category->getName() === $name) {
                return (int) $category->getId();
            }
        }

        self::fail(sprintf('Catégorie « %s » absente des fixtures.', $name));
    }

    /** @return list<string> */
    protected function labels(Crawler $crawler, string $row): array
    {
        return $crawler
            ->filter(sprintf('[data-test="%s"] [data-test="filter-label"]', $row))
            ->each(static fn(Crawler $node): string => $node->text());
    }

    protected function chip(Crawler $crawler, string $row, string $label): Crawler
    {
        $chip = $crawler
            ->filter(sprintf('[data-test="%s"]', $row))
            ->reduce(static fn(Crawler $node): bool => $node->filter('[data-test="filter-label"]')->text() === $label);
        self::assertCount(1, $chip);

        return $chip;
    }

    /** Adresse d'une pastille, crochets décodés pour la lecture. */
    protected function chipHref(Crawler $crawler, string $row, string $label): string
    {
        return urldecode((string) $this->chip($crawler, $row, $label)->attr('href'));
    }

    protected function teamCategory(string $name, Team $team): int
    {
        $id = $this->createCategory($name);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $category = $entityManager->find(Category::class, $id);
        self::assertNotNull($category);
        $category->setTeam($team);
        $entityManager->flush();

        return $id;
    }
}
