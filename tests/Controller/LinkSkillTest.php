<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Link;
use App\Enum\Type\SkillOrigin;
use Doctrine\ORM\EntityManagerInterface;

/** Un membre marque ou démarque un lien comme skill depuis sa carte, et retrouve la page d'où il vient. */
final class LinkSkillTest extends LinkWebTestCase
{
    public function testMemberMarksThenUnmarksALinkAndKeepsTheirFilters(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $url = 'https://github.com/acme/skills-' . $run;
        $this->submit($client, ['url' => $url, 'categories' => [$this->createCategory('Skills ' . $run)]]);
        $page = 'http://localhost/?q=' . $run;

        $crawler = $client->request('GET', $page);
        self::assertSelectorNotExists('[data-test="link-skill"]');
        $client->submit($crawler->filter('[data-test="link-skill-toggle"]')->form(), [], ['HTTP_REFERER' => $page]);

        self::assertResponseRedirects($page, 303);
        $link = $this->linkByUrl($url);
        self::assertTrue($link->isSkill());
        self::assertSame(SkillOrigin::Member, $link->getSkillOrigin());

        $crawler = $client->followRedirect();
        self::assertSelectorExists('[data-test="link-card"] [data-test="link-skill"]');
        $client->submit($crawler->filter('[data-test="link-skill-toggle"]')->form(), [], ['HTTP_REFERER' => $page]);

        $client->followRedirect();
        self::assertSelectorNotExists('[data-test="link-skill"]');
        self::assertFalse($this->reloaded($url)->isSkill());
        self::assertSame(SkillOrigin::Member, $this->reloaded($url)->getSkillOrigin());
    }

    public function testAnotherSiteIsNeverTheRedirectTarget(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $this->submit($client, [
            'url' => 'https://example.com/' . $run,
            'categories' => [$this->createCategory('Retour ' . $run)],
        ]);
        $crawler = $client->request('GET', '/?q=' . $run);

        $client->submit(
            $crawler->filter('[data-test="link-skill-toggle"]')->form(),
            [],
            [
                'HTTP_REFERER' => 'https://ailleurs.example/',
            ],
        );

        self::assertResponseRedirects('/', 303);
    }

    public function testAnInvalidTokenChangesNothing(): void
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $url = 'https://example.com/' . $run;
        $this->submit($client, ['url' => $url, 'categories' => [$this->createCategory('Jeton ' . $run)]]);

        $client->request('POST', sprintf('/liens/%d/skill', $this->linkByUrl($url)->getId()), [
            '_token' => 'invalide',
            'skill' => '1',
        ]);

        // Un jeton CSRF invalide est une erreur d'authentification : le firewall renvoie vers la connexion.
        self::assertResponseRedirects('/login');
        self::assertNull($this->reloaded($url)->getSkillOrigin());
    }

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $client = self::createClient();

        $client->request('POST', '/liens/1/skill', ['skill' => '1']);

        self::assertResponseRedirects('/login');
    }

    private function reloaded(string $url): Link
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();

        return $this->linkByUrl($url);
    }
}
