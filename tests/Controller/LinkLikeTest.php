<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\User;
use App\Repository\LinkRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/** Un membre aime un lien depuis sa carte : seul le bouton se recharge, et le posteur ne peut pas aimer son lien. */
final class LinkLikeTest extends LinkWebTestCase
{
    public function testMemberLikesThenUnlikesALinkInsideItsFrame(): void
    {
        [$client, $id, $page] = $this->linkPostedByAdminSeenBy('karim@example.com');
        $frame = sprintf('turbo-frame#link-like-%d', $id);

        $crawler = $client->request('GET', $page);
        self::assertSelectorExists($frame . ' [data-test="link-like"][aria-pressed="false"]');
        $client->submit($crawler->filter($frame . ' form')->form(), [], ['HTTP_TURBO_FRAME' => 'link-like-' . $id]);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists($frame . ' [data-test="link-like"][aria-pressed="true"]');
        self::assertSelectorTextSame($frame . ' [data-test="link-like-count"]', '1');
        self::assertSame(1, $this->likeCount($id));

        $crawler = $client->request('GET', $page);
        self::assertSelectorExists($frame . ' [data-test="link-like"][aria-pressed="true"]');
        $client->submit($crawler->filter($frame . ' form')->form(), [], ['HTTP_TURBO_FRAME' => 'link-like-' . $id]);

        self::assertSelectorTextSame($frame . ' [data-test="link-like-count"]', '0');
        self::assertSame(0, $this->likeCount($id));
    }

    public function testWithoutTurboTheMemberGoesBackToTheirPage(): void
    {
        [$client, $id, $page] = $this->linkPostedByAdminSeenBy('karim@example.com');

        $crawler = $client->request('GET', $page);
        $client->submit(
            $crawler->filter(sprintf('turbo-frame#link-like-%d form', $id))->form(),
            [],
            [
                'HTTP_REFERER' => $page,
            ],
        );

        self::assertResponseRedirects($page, 303);
        self::assertSame(1, $this->likeCount($id));
    }

    public function testTheLikedStateIsOnlyShownToTheMemberWhoLiked(): void
    {
        [$client, $id, $page] = $this->linkPostedByAdminSeenBy('karim@example.com');
        $crawler = $client->request('GET', $page);
        $client->submit($crawler->filter(sprintf('turbo-frame#link-like-%d form', $id))->form());

        $client->loginUser($this->user('marie@example.com'));
        $client->request('GET', $page);

        self::assertSelectorExists(sprintf(
            'turbo-frame#link-like-%d [data-test="link-like"][aria-pressed="false"]',
            $id,
        ));
        self::assertSelectorTextSame(sprintf('turbo-frame#link-like-%d [data-test="link-like-count"]', $id), '1');
    }

    public function testThePosterSeesTheCountWithoutAButtonAndIsRefused(): void
    {
        [$client, $id, $page] = $this->linkPostedByAdminSeenBy('karim@example.com');
        // Un lien de karim donne à l'admin un formulaire, donc un jeton valide pour sa session.
        $run = substr((string) strrchr(haystack: $page, needle: '='), offset: 1);
        $this->submit($client, [
            'url' => 'https://example.com/karim-' . $run,
            'categories' => [$this->createCategory('Karim ' . $run)],
        ]);
        $client->loginUser($this->user('admin@example.com'));

        $crawler = $client->request('GET', $page);
        self::assertSelectorNotExists(sprintf('turbo-frame#link-like-%d [data-test="link-like"]', $id));
        self::assertSelectorTextSame(sprintf('turbo-frame#link-like-%d [data-test="link-like-count"]', $id), '0');
        $token = $crawler
            ->filter('[data-test="link-like"]')
            ->closest('form')
            ?->filter('input[name="_token"]')
            ->attr('value');

        $client->request('POST', sprintf('/liens/%d/jaime', $id), ['_token' => $token, 'liked' => '1']);

        self::assertResponseStatusCodeSame(403);
        self::assertSame(0, $this->likeCount($id));
    }

    public function testAnInvalidTokenChangesNothing(): void
    {
        [$client, $id] = $this->linkPostedByAdminSeenBy('karim@example.com');

        $client->request('POST', sprintf('/liens/%d/jaime', $id), ['_token' => 'invalide', 'liked' => '1']);

        // Un jeton CSRF invalide est une erreur d'authentification : le firewall renvoie vers la connexion.
        self::assertResponseRedirects('/login');
        self::assertSame(0, $this->likeCount($id));
    }

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $client = self::createClient();

        $client->request('POST', '/liens/1/jaime', ['liked' => '1']);

        self::assertResponseRedirects('/login');
    }

    /** @return array{KernelBrowser, int, string} */
    private function linkPostedByAdminSeenBy(string $email): array
    {
        $client = $this->loggedClient();
        $run = uniqid();
        $url = 'https://example.com/aime-' . $run;
        $this->submit($client, ['url' => $url, 'categories' => [$this->createCategory('Aimé ' . $run)]]);
        $client->loginUser($this->user($email));

        return [$client, (int) $this->linkByUrl($url)->getId(), 'http://localhost/?q=' . $run];
    }

    private function user(string $email): User
    {
        $repository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);

        return $repository->findOneByEmail($email) ?? self::fail('Compte absent.');
    }

    private function likeCount(int $id): int
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();
        $repository = self::getContainer()->get(LinkRepository::class);
        self::assertInstanceOf(LinkRepository::class, $repository);
        $link = $repository->find($id);
        self::assertNotNull($link);

        return $link->getLikeCount();
    }
}
