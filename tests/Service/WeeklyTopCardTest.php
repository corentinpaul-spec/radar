<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\SourceType;
use App\Service\Preview\LinkPreview;
use App\Service\WeeklyTopCard;
use App\Service\WeeklyTopWindow;
use App\Twig\LinkExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class WeeklyTopCardTest extends TestCase
{
    public function testListsTheLinksInOrderWithTheirLikesAndCategories(): void
    {
        $card = $this->card($this->message([
            $this->link('Maestro', 3, ['Tester une app mobile', 'Outils QA']),
            $this->link('Pest', 1, []),
        ]));

        self::assertSame(
            ['title' => 'Top hebdo', 'subtitle' => 'Les liens les plus aimés du 30/11 au 06/12'],
            $card['header'],
        );
        $first = $card['widgets'][0] ?? self::fail('Premier lien absent.');
        $second = $card['widgets'][1] ?? self::fail('Deuxième lien absent.');
        self::assertSame('#1 · 3 j\'aime', $first['topLabel']);
        self::assertSame('<b>Maestro</b>', $first['text']);
        self::assertSame('Tester une app mobile, Outils QA', $first['bottomLabel'] ?? null);
        self::assertSame('https://radar.example/app_link_show', $first['button']['onClick']['openLink']['url']);
        self::assertSame('#2 · 1 j\'aime', $second['topLabel']);
        self::assertArrayNotHasKey('bottomLabel', $second);
    }

    public function testNamesNobodyAndEscapesExternalText(): void
    {
        $message = $this->message([$this->link('<users/all>', 2, ['<a href="https://piege.example">QA</a>'])]);
        $json = (string) json_encode(
            $message->getOptions()?->toArray(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        self::assertStringNotContainsString('marie', $json);
        self::assertStringContainsString('‹users/all›', $json);
        self::assertStringNotContainsString('<users', $json);
        self::assertStringNotContainsString('<a ', $json);
    }

    /** @param list<Link> $links */
    private function message(array $links): ChatMessage
    {
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator
            ->method('generate')
            ->willReturnCallback(static fn(string $route): string => 'https://radar.example/' . $route);

        return new WeeklyTopCard($urlGenerator, new LinkExtension())->message(
            WeeklyTopWindow::before(new \DateTimeImmutable('2026-12-07 10:00', new \DateTimeZone('Europe/Paris'))),
            $links,
        );
    }

    /**
     * @return array{
     *     header: array<string, string>,
     *     widgets: list<array{topLabel: string, text: string, bottomLabel?: string, button: array{onClick: array{openLink: array{url: string}}}}>
     * }
     */
    private function card(ChatMessage $message): array
    {
        /** @var array{cardsV2: array{0: array{card: array{header: array<string, string>, sections: array{0: array{widgets: list<array{decoratedText: array{topLabel: string, text: string, bottomLabel?: string, button: array{onClick: array{openLink: array{url: string}}}}}>}}}}}} $payload */
        $payload = $message->getOptions()?->toArray() ?? [];
        $card = $payload['cardsV2'][0]['card'];

        return [
            'header' => $card['header'],
            'widgets' => array_column($card['sections'][0]['widgets'], 'decoratedText'),
        ];
    }

    /** @param list<string> $categories */
    private function link(string $title, int $likes, array $categories): Link
    {
        $link = new Link(
            'https://example.com/' . $likes,
            'https://example.com/' . $likes,
            array_map(static fn(string $name): Category => new Category($name, new \DateTimeImmutable()), $categories),
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
        $link->applyPreview(new LinkPreview(title: $title), null, null, new \DateTimeImmutable());
        $link->recountLikes($likes);

        return $link;
    }
}
