<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Link;
use App\Enum\Type\SkillOrigin;
use App\Repository\AiLinkRepository;
use App\Tests\Service\AiTestCase;

final class AiLinkRepositoryTest extends AiTestCase
{
    public function testUnclassifiedOrUndescribedLinksAreEligibleMostRecentFirst(): void
    {
        $category = $this->category();
        $unclassified = $this->link([], ['description' => 'Décrit.', 'postedAt' => '+60 years']);
        $undescribed = $this->link([$category], ['postedAt' => '+61 years']);
        $complete = $this->link([$category], [
            'description' => 'Décrit.',
            'postedAt' => '+62 years',
            'skillOrigin' => SkillOrigin::Ai,
        ]);
        $pending = $this->link([], ['pending' => true, 'postedAt' => '+63 years']);

        $ids = self::ids($this->repository()->findEligible(2));

        self::assertSame([$undescribed->getId(), $unclassified->getId()], $ids);
        self::assertNotContains($complete->getId(), $ids);
        self::assertNotContains($pending->getId(), $ids);
        self::assertNotContains($complete->getId(), self::ids($this->repository()->findEligible(1000)));
    }

    public function testLinksNeverExaminedForSkillAreEligibleAfterTheLinksToComplete(): void
    {
        $category = $this->category();
        $toExamine = $this->link([$category], ['description' => 'Décrit.', 'postedAt' => '+66 years']);
        $toClassify = $this->link([], ['description' => 'Décrit.', 'postedAt' => '+65 years']);
        $byMember = $this->link([$category], [
            'description' => 'Décrit.',
            'postedAt' => '+67 years',
            'skillOrigin' => SkillOrigin::Member,
        ]);

        $ids = self::ids($this->repository()->findEligible(1000));

        self::assertContains($toExamine->getId(), $ids);
        self::assertNotContains($byMember->getId(), $ids);
        self::assertLessThan(
            array_search($toExamine->getId(), $ids, strict: true),
            array_search($toClassify->getId(), $ids, strict: true),
        );
    }

    public function testLinksTheAiAlreadyTriedYieldToNeverTriedOnes(): void
    {
        $tried = $this->link([], ['postedAt' => '+90 years']);
        $neverTried = $this->link([], ['postedAt' => '+89 years']);
        $this->repository()->markAttempted([$tried], new \DateTimeImmutable());

        $ids = self::ids($this->repository()->findEligible(1000));

        self::assertLessThan(
            array_search($tried->getId(), $ids, strict: true),
            array_search($neverTried->getId(), $ids, strict: true),
        );
        self::assertSame($neverTried->getId(), $ids[0] ?? null);
        self::assertNotNull($this->reload($tried)->getAiAttemptedAt());
    }

    public function testPaginatesWithOffset(): void
    {
        $older = $this->link([], ['postedAt' => '+70 years']);
        $newer = $this->link([], ['postedAt' => '+71 years']);

        self::assertSame([$newer->getId()], self::ids($this->repository()->findEligible(1)));
        self::assertSame([$older->getId()], self::ids($this->repository()->findEligible(1, 1)));
    }

    public function testSummarizesCategoriesWithTheirMostRecentTitles(): void
    {
        $category = $this->category();
        $this->link([$category], ['title' => 'Ancien', 'postedAt' => '+80 years']);
        $this->link([$category], ['title' => 'Récent', 'postedAt' => '+81 years']);

        $summary = $this->repository()->summarize([$category], 1)[0];

        self::assertSame(2, $summary->linkCount);
        self::assertSame(['Récent'], $summary->sampleTitles);
    }

    private function repository(): AiLinkRepository
    {
        return $this->service(AiLinkRepository::class);
    }

    /**
     * @param list<Link> $links
     *
     * @return list<int|null>
     */
    private static function ids(array $links): array
    {
        return array_map(static fn(Link $link): ?int => $link->getId(), $links);
    }
}
