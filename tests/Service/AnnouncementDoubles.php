<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AnnouncementChannel;
use App\Message\SendAnnouncement;
use App\Repository\AnnouncementRuleRepository;
use App\Service\AnnouncementRouter;
use App\Service\GoogleChatWebhook;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Notifier\Message\ChatMessage;

/**
 * Doublures de l'annonce pour les tests unitaires : un routage qui mène toujours au même channel (ou à aucun), et un bus
 * qui livre chaque carte à `$onSend` au lieu de la mettre en file.
 *
 * @phpstan-require-extends TestCase
 */
trait AnnouncementDoubles
{
    private function announcementRouter(): AnnouncementRouter
    {
        return $this->routerTo(self::testChannel());
    }

    private function routerWithoutChannel(): AnnouncementRouter
    {
        return $this->routerTo(null);
    }

    private function routerTo(?AnnouncementChannel $channel): AnnouncementRouter
    {
        $rules = $this->createStub(AnnouncementRuleRepository::class);
        $rules->method('findChannelFor')->willReturn($channel);

        return new AnnouncementRouter($rules);
    }

    /** @param \Closure(ChatMessage): void $onSend */
    private function announcementBus(\Closure $onSend): MessageBusInterface
    {
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static function (object $message) use ($onSend): Envelope {
            if ($message instanceof SendAnnouncement) {
                $onSend($message->message);
            }

            return new Envelope($message);
        });

        return $bus;
    }

    private static function testChannel(): AnnouncementChannel
    {
        return new AnnouncementChannel(
            'Veille',
            GoogleChatWebhook::fromUrl('https://chat.googleapis.com/v1/spaces/TEST/messages?key=cle&token=jeton'),
            new \DateTimeImmutable(),
        );
    }
}
