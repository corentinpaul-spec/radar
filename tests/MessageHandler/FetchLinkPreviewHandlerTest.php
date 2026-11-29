<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\Category;
use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\PreviewStatus;
use App\Enum\Type\SourceType;
use App\Message\FetchLinkPreview;
use App\MessageHandler\FetchLinkPreviewHandler;
use App\Repository\LinkRepository;
use App\Service\LinkAnnouncementCard;
use App\Service\LinkAnnouncer;
use App\Service\LinkLocks;
use App\Service\Preview\LinkBannerStore;
use App\Tests\Service\Preview\PreviewFixture;
use App\Tests\Service\Preview\PreviewTestKit;
use App\Twig\LinkExtension;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class FetchLinkPreviewHandlerTest extends TestCase
{
    public function testEnrichesThenAnnouncesWithRealTitle(): void
    {
        $link = PreviewTestKit::link('https://example.com/post');
        $sent = [];

        $this->handler($link, new MockHttpClient($this->html()), $sent)(new FetchLinkPreview(1));

        self::assertSame(PreviewStatus::Ready, $link->getPreviewStatus());
        self::assertNotNull($link->getAnnouncedAt());
        self::assertStringStartsWith('Titre · ', $sent[0] ?? '');
    }

    public function testResolvesXPostThroughOEmbed(): void
    {
        $link = PreviewTestKit::link('https://x.com/symfony/status/2115798561954648231', SourceType::X);
        $client = new MockHttpClient(new MockResponse(PreviewFixture::content('x-oembed.json')));
        $sent = [];

        $this->handler($link, $client, $sent)(new FetchLinkPreview(1));

        self::assertSame(PreviewStatus::Ready, $link->getPreviewStatus());
        self::assertSame('Symfony', $link->getAuthor());
        self::assertSame(1, $client->getRequestsCount());
    }

    public function testRefreshNeverAnnouncesTwice(): void
    {
        $link = PreviewTestKit::link('https://example.com/post');
        $sent = [];

        $this->handler($link, new MockHttpClient($this->html()), $sent)(new FetchLinkPreview(1));
        $this->handler($link, new MockHttpClient($this->html()), $sent)(new FetchLinkPreview(1));

        self::assertCount(1, $sent);
    }

    public function testUnclassifiedLinkIsAnnouncedOnceClassifiedDuringItsPreview(): void
    {
        $link = new Link(
            'https://example.com/post',
            'https://example.com/post',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
        $sent = [];

        $this->handler($link, new MockHttpClient($this->html()), $sent)(new FetchLinkPreview(1));
        self::assertSame([], $sent);

        $link->addCategory(new Category('Veille', new \DateTimeImmutable()));
        $this->handler($link, new MockHttpClient($this->html()), $sent)(new FetchLinkPreview(1));
        $this->handler($link, new MockHttpClient($this->html()), $sent)(new FetchLinkPreview(1));

        self::assertCount(1, $sent);
    }

    public function testIgnoresDeletedLink(): void
    {
        $repository = $this->createStub(LinkRepository::class);
        $repository->method('find')->willReturn(null);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');
        $client = new MockHttpClient();
        $sent = [];

        new FetchLinkPreviewHandler(
            $repository,
            PreviewTestKit::enricher($client),
            $entityManager,
            $this->announcer($sent),
            new LinkLocks(new LockFactory(new InMemoryStore())),
        )(new FetchLinkPreview(1));

        self::assertSame(0, $client->getRequestsCount());
    }

    public function testLinkClassifiedDuringEnrichmentIsAnnouncedOnceThePreviewIsSaved(): void
    {
        $link = new Link(
            'https://example.com/post',
            'https://example.com/post',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
        // Classé par un membre pendant la construction de l'aperçu : la relecture sous verrou le voit.
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager
            ->method('refresh')
            ->willReturnCallback(static function (Link $refreshed): void {
                $refreshed->addCategory(new Category('Veille', new \DateTimeImmutable()));
            });
        $sent = [];

        $this->handler($link, new MockHttpClient($this->html()), $sent, $entityManager)(new FetchLinkPreview(1));

        self::assertCount(1, $sent);
        self::assertNotNull($link->getAnnouncedAt());
    }

    /** @param list<string> $sent */
    private function handler(
        Link $link,
        MockHttpClient $client,
        array &$sent,
        ?EntityManagerInterface $entityManager = null,
    ): FetchLinkPreviewHandler {
        $repository = $this->createStub(LinkRepository::class);
        $repository->method('find')->willReturn($link);

        return new FetchLinkPreviewHandler(
            $repository,
            PreviewTestKit::enricher($client),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $this->announcer($sent),
            new LinkLocks(new LockFactory(new InMemoryStore())),
        );
    }

    /** @param list<string> $sent texte des annonces envoyées */
    private function announcer(array &$sent): LinkAnnouncer
    {
        $chatter = $this->createStub(ChatterInterface::class);
        $chatter
            ->method('send')
            ->willReturnCallback(static function (ChatMessage $message) use (&$sent): null {
                $sent[] = $message->getSubject();

                return null;
            });

        return new LinkAnnouncer(
            $chatter,
            new LinkAnnouncementCard($this->createStub(UrlGeneratorInterface::class), new LinkExtension()),
            new MockClock(),
            new LinkBannerStore(new Filesystem(new InMemoryFilesystemAdapter()), new NullLogger(), 'secret'),
        );
    }

    private function html(): MockResponse
    {
        return new MockResponse('<title>Titre</title>', ['response_headers' => ['content-type' => 'text/html']]);
    }
}
