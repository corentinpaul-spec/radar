<?php

declare(strict_types=1);

namespace App\Tests\Entity;

use App\Entity\Link;
use App\Entity\Source;
use App\Entity\User;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\SkillOrigin;
use App\Enum\Type\SourceType;
use PHPUnit\Framework\TestCase;

final class LinkFamilyTest extends TestCase
{
    public function testALinkOfNoFamilyIsOther(): void
    {
        self::assertSame([LinkFamily::Other], $this->link()->getFamilies());
    }

    public function testASkillPostedByAMemberIsOnlyASkill(): void
    {
        $link = $this->link();

        $link->markSkill(true, SkillOrigin::Member);

        self::assertSame([LinkFamily::Skill], $link->getFamilies());
        self::assertSame(SkillOrigin::Member, $link->getSkillOrigin());
    }

    public function testALinkOfAFollowedSourceIsRssAndCanAlsoBeASkill(): void
    {
        $link = $this->link(new Source('https://example.com/feed', 'Blog', [], new \DateTimeImmutable()));
        self::assertSame([LinkFamily::Rss], $link->getFamilies());

        $link->markSkill(true, SkillOrigin::Ai);
        self::assertSame([LinkFamily::Rss, LinkFamily::Skill], $link->getFamilies());

        $link->markSkill(false, SkillOrigin::Member);
        self::assertSame([LinkFamily::Rss], $link->getFamilies());
    }

    private function link(?Source $source = null): Link
    {
        return new Link(
            'https://example.com/article',
            'https://example.com/article',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
            source: $source,
        );
    }
}
