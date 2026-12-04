<?php

declare(strict_types=1);

namespace App\Tests\MessageHandler;

use App\Enum\Type\AiPassTrigger;
use App\Message\FetchLinkPreview;
use App\Message\RunAiPass;
use App\Message\SendAnnouncement;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Transport\Sender\SendersLocatorInterface;
use Symfony\Component\Notifier\Message\ChatMessage;

/** Une rafale d'aperçus ne retarde plus les annonces : le worker vide `announce` avant `async`. */
final class MessageRoutingTest extends KernelTestCase
{
    /** @return iterable<string, array{object, string}> */
    public static function messages(): iterable
    {
        yield 'annonce Chat' => [new SendAnnouncement(1, new ChatMessage('Un lien')), 'announce'];
        yield 'passage IA' => [new RunAiPass(AiPassTrigger::Manual), 'announce'];
        yield 'aperçu' => [new FetchLinkPreview(1), 'async'];
    }

    #[DataProvider('messages')]
    public function testMessageGoesToItsTransport(object $message, string $transport): void
    {
        $locator = self::getContainer()->get('messenger.senders_locator');
        self::assertInstanceOf(SendersLocatorInterface::class, $locator);

        $senders = iterator_to_array($locator->getSenders(new Envelope($message)));

        self::assertSame([$transport], array_keys($senders));
    }
}
