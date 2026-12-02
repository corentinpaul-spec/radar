<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Entity\AnnouncementChannel;
use App\Message\SendAnnouncement;
use App\MessageHandler\SendAnnouncementHandler;
use App\Repository\AnnouncementChannelRepository;
use App\Service\AnnouncementChannelTransportFactory;
use App\Service\GoogleChatWebhook;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\Notifier\Bridge\GoogleChat\GoogleChatTransportFactory;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Notifier\Transport;

final class SendAnnouncementHandlerTest extends TestCase
{
    /** @var list<string> */
    private array $requested = [];

    public function testSendsTheCardToTheSpaceChosenWhenItWasQueued(): void
    {
        $this->handler($this->channel('VIDEOS'))(new SendAnnouncement(7, new ChatMessage('Un lien')));

        self::assertCount(1, $this->requested);
        self::assertStringStartsWith(
            'https://chat.googleapis.com/v1/spaces/VIDEOS/messages?',
            $this->requested[0] ?? '',
        );
    }

    public function testGivesUpWhenTheSpaceWasRemovedMeanwhile(): void
    {
        $this->handler(null)(new SendAnnouncement(7, new ChatMessage('Un lien')));

        self::assertSame([], $this->requested);
    }

    private function handler(?AnnouncementChannel $channel): SendAnnouncementHandler
    {
        $channels = $this->createStub(AnnouncementChannelRepository::class);
        $channels->method('find')->willReturn($channel);
        $client = new MockHttpClient(function (string $_method, string $url): JsonMockResponse {
            $this->requested[] = $url;

            return new JsonMockResponse(['name' => 'spaces/VIDEOS/messages/1']);
        });

        return new SendAnnouncementHandler(
            $channels,
            new AnnouncementChannelTransportFactory(new Transport([new GoogleChatTransportFactory(client: $client)])),
            new NullLogger(),
        );
    }

    private function channel(string $googleSpace): AnnouncementChannel
    {
        return new AnnouncementChannel(
            $googleSpace,
            GoogleChatWebhook::fromUrl(sprintf(
                'https://chat.googleapis.com/v1/spaces/%s/messages?key=cle&token=jeton',
                $googleSpace,
            )),
            new \DateTimeImmutable(),
        );
    }
}
