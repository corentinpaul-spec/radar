<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\Type\SkillOrigin;
use App\Service\AiPassJournal;
use App\Service\LinkSkillMarker;

final class LinkSkillMarkerTest extends AiTestCase
{
    public function testAMemberDecisionWinsOverTheAi(): void
    {
        $link = $this->link();
        $this->marker()->markByMember($link, true);
        $pass = $this->pass();

        self::assertFalse($this->marker()->markByAi($pass, $link, false));

        $saved = $this->reload($link);
        self::assertTrue($saved->isSkill());
        self::assertSame(SkillOrigin::Member, $saved->getSkillOrigin());
        self::assertSame(['skipped'], self::entryTypes($pass));
    }

    public function testAMemberOverridesAMarkingOfTheAi(): void
    {
        $link = $this->link();
        $this->marker()->markByAi($this->pass(), $link, true);

        $this->marker()->markByMember($link, false);

        $saved = $this->reload($link);
        self::assertFalse($saved->isSkill());
        self::assertSame(SkillOrigin::Member, $saved->getSkillOrigin());
    }

    public function testTheAiMarksThenCorrectsItsOwnMarking(): void
    {
        $link = $this->link();
        $pass = $this->pass();

        self::assertTrue($this->marker()->markByAi($pass, $link, true));
        self::assertTrue($link->isSkill());

        self::assertTrue($this->marker()->markByAi($pass, $link, false));
        $saved = $this->reload($link);
        self::assertFalse($saved->isSkill());
        self::assertSame(SkillOrigin::Ai, $saved->getSkillOrigin());
        self::assertSame(['skill_marked', 'skill_unmarked'], self::entryTypes($pass));
    }

    public function testAFirstNoIsRecordedOnTheLinkButNotInTheJournal(): void
    {
        $link = $this->link();
        $pass = $this->pass();

        self::assertTrue($this->marker()->markByAi($pass, $link, false));

        self::assertSame(SkillOrigin::Ai, $this->reload($link)->getSkillOrigin());
        self::assertSame([], self::entryTypes($pass));
    }

    public function testTheSameAnswerTwiceChangesNothing(): void
    {
        $link = $this->link();
        $pass = $this->pass();
        $this->marker()->markByAi($pass, $link, true);

        self::assertFalse($this->marker()->markByAi($pass, $link, true));
        self::assertSame(['skill_marked'], self::entryTypes($pass));
    }

    public function testAClosedPassIsRefused(): void
    {
        $link = $this->link();
        $pass = $this->pass();
        $this->service(AiPassJournal::class)->finish($pass);

        $this->expectException(\LogicException::class);

        $this->marker()->markByAi($pass, $link, true);
    }

    private function marker(): LinkSkillMarker
    {
        return $this->service(LinkSkillMarker::class);
    }
}
