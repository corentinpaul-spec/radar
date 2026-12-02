<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Exception\InvalidWebhookUrlException;
use App\Service\GoogleChatWebhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class GoogleChatWebhookTest extends TestCase
{
    public function testReadsTheAddressGivenByGoogleChatAndTurnsItIntoADsn(): void
    {
        $webhook = GoogleChatWebhook::fromUrl(
            'https://chat.googleapis.com/v1/spaces/AAQAxyz/messages?key=AIzaCle&token=ab-c%3D',
        );

        self::assertSame('AAQAxyz', $webhook->space);
        self::assertSame('googlechat://AIzaCle:ab-c%3D@default/AAQAxyz', $webhook->dsn());
        self::assertSame(
            'https://chat.googleapis.com/v1/spaces/AAQAxyz/messages?key=AIzaCle&token=ab-c%3D',
            $webhook->url(),
        );
    }

    /** @return iterable<string, array{string}> */
    public static function foreignAddresses(): iterable
    {
        yield 'autre messagerie' => ['https://hooks.slack.com/services/T000/B000/XXXX'];
        yield 'http' => ['http://chat.googleapis.com/v1/spaces/A/messages?key=k&token=t'];
        yield 'sans jeton' => ['https://chat.googleapis.com/v1/spaces/A/messages?key=k'];
        yield 'sans clé' => ['https://chat.googleapis.com/v1/spaces/A/messages?token=t'];
        yield 'autre chemin' => ['https://chat.googleapis.com/v1/spaces/A?key=k&token=t'];
        yield 'pas une adresse' => ['espace de test'];
    }

    #[DataProvider('foreignAddresses')]
    public function testRefusesAnythingElse(string $url): void
    {
        $this->expectException(InvalidWebhookUrlException::class);

        GoogleChatWebhook::fromUrl($url);
    }
}
