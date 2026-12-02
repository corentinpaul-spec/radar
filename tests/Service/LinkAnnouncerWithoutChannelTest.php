<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\SourceType;
use App\Exception\NoAnnouncementChannelException;
use App\Service\LinkAnnouncementCard;
use App\Service\LinkAnnouncer;
use App\Service\Preview\LinkBannerStore;
use App\Twig\LinkExtension;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class LinkAnnouncerWithoutChannelTest extends TestCase
{
    use AnnouncementDoubles;

    /** @var list<ChatMessage> */
    private array $sent = [];

    public function testTheLinkStaysUnannounced(): void
    {
        $link = $this->link();

        $this->announcer()->announce($link);

        self::assertSame([], $this->sent);
        self::assertNull($link->getAnnouncedAt());
    }

    public function testReannounceIsRefused(): void
    {
        $this->expectException(NoAnnouncementChannelException::class);

        $this->announcer()->reannounce($this->link());
    }

    private function announcer(): LinkAnnouncer
    {
        return new LinkAnnouncer(
            $this->routerWithoutChannel(),
            $this->announcementBus(function (ChatMessage $message): void {
                $this->sent[] = $message;
            }),
            new LinkAnnouncementCard($this->createStub(UrlGeneratorInterface::class), new LinkExtension()),
            new MockClock(),
            new LinkBannerStore(new Filesystem(new InMemoryFilesystemAdapter()), new NullLogger(), 'secret'),
        );
    }

    private function link(): Link
    {
        return new Link(
            'https://maestro.dev',
            'https://maestro.dev',
            [new Category('Outils QA', new \DateTimeImmutable())],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
    }
}
