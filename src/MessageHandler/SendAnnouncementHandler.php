<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\SendAnnouncement;
use App\Repository\AnnouncementChannelRepository;
use App\Service\AnnouncementChannelTransportFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class SendAnnouncementHandler
{
    public function __construct(
        private AnnouncementChannelRepository $channelRepository,
        private AnnouncementChannelTransportFactory $transports,
        private LoggerInterface $logger,
    ) {}

    public function __invoke(SendAnnouncement $message): void
    {
        $channel = $this->channelRepository->find($message->channelId);
        if (null === $channel) {
            $this->logger->warning('Annonce abandonnée : le channel {channel} a été supprimé avant l\'envoi.', [
                'channel' => $message->channelId,
            ]);

            return;
        }

        $this->transports->create($channel)->send($message->message);
    }
}
