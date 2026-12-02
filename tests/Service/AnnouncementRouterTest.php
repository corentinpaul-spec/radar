<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AnnouncementChannel;
use App\Entity\Link;
use App\Entity\Source;
use App\Entity\User;
use App\Enum\Type\AnnouncementTarget;
use App\Enum\Type\SourceType;
use App\Repository\AnnouncementRuleRepository;
use App\Service\AnnouncementRouter;
use App\Service\GoogleChatWebhook;
use PHPUnit\Framework\TestCase;

final class AnnouncementRouterTest extends TestCase
{
    public function testMemberLinkGoesToTheRuleOfItsType(): void
    {
        $videos = $this->channel('VIDEOS');

        $channel = $this->router([
            'youtube' => $videos,
            'general' => $this->channel('GENERAL'),
        ])->channelFor($this->link(SourceType::YouTube));

        self::assertSame($videos, $channel);
    }

    public function testMemberLinkWithoutRuleForItsTypeGoesToTheGeneralDefault(): void
    {
        $general = $this->channel('GENERAL');

        $channel = $this->router([
            'youtube' => $this->channel('VIDEOS'),
            'general' => $general,
        ])->channelFor($this->link(SourceType::Article));

        self::assertSame($general, $channel);
    }

    public function testFollowedSourceArticleGoesToTheRssDefaultWhateverItsType(): void
    {
        $rss = $this->channel('RSS');

        $channel = $this->router([
            'rss' => $rss,
            'youtube' => $this->channel('VIDEOS'),
            'general' => $this->channel('GENERAL'),
        ])->channelFor($this->link(
            SourceType::YouTube,
            new Source('https://example.com/feed', 'Flux', [], new \DateTimeImmutable()),
        ));

        self::assertSame($rss, $channel);
    }

    public function testFollowedSourceArticleWithoutRssChannelGoesToTheDefaultNotToItsType(): void
    {
        $default = $this->channel('DEFAUT');

        $channel = $this->router([
            'article' => $this->channel('ARTICLES'),
            'general' => $default,
        ])->channelFor($this->link(
            SourceType::Article,
            new Source('https://example.com/feed', 'Flux', [], new \DateTimeImmutable()),
        ));

        self::assertSame($default, $channel);
    }

    public function testNoRuleAtAllMeansNoChannel(): void
    {
        self::assertNull($this->router([])->channelFor($this->link(SourceType::GitHub)));
    }

    /** @param array<string, AnnouncementChannel> $channels channel de chaque cible configurée, indexé par sa valeur */
    private function router(array $channels): AnnouncementRouter
    {
        $rules = $this->createStub(AnnouncementRuleRepository::class);
        $rules
            ->method('findChannelFor')
            ->willReturnCallback(
                static fn(AnnouncementTarget $target): ?AnnouncementChannel => $channels[$target->value] ?? null,
            );

        return new AnnouncementRouter($rules);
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

    private function link(SourceType $type, ?Source $source = null): Link
    {
        return new Link(
            'https://example.com',
            'https://example.com',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            $type,
            source: $source,
        );
    }
}
