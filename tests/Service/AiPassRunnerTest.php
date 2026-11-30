<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Ai\CategoryMerge;
use App\Ai\LinkAdvice;
use App\Ai\TaxonomyAdvice;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\AiPassStatus;
use App\Enum\Type\AiPassTrigger;
use App\Repository\CategoryRepository;
use App\Service\AiLinkPass;
use App\Service\AiPassRunner;
use App\Tests\Ai\FakeLinkAdvisor;
use App\Tests\Ai\FakeTaxonomyAdvisor;

final class AiPassRunnerTest extends AiTestCase
{
    public function testClassifiesAndDescribesEligibleLinksThenCloses(): void
    {
        $link = $this->link();

        $pass = $this->runner()->run(AiPassTrigger::Scheduled) ?? self::fail('Passage ignoré.');

        self::assertSame(AiPassStatus::Completed, $pass->getStatus());
        $saved = $this->reload($link);
        self::assertSame(FakeLinkAdvisor::DESCRIPTION, $saved->getDescription());
        self::assertSame(
            [FakeLinkAdvisor::CATEGORY],
            $saved
                ->getCategories()
                ->map(static fn(Category $c): string => $c->getName())
                ->getValues(),
        );
        self::assertNotNull($saved->getAiClassifiedAt());
    }

    public function testSendsAtMostThirtyLinksMostRecentFirstInOneCall(): void
    {
        $links = [];
        for ($i = 0; $i <= AiLinkPass::LINK_LIMIT; ++$i) {
            $links[] = $this->link([], ['postedAt' => sprintf('+%d years', 100 + $i)]);
        }

        $this->runner()->run(AiPassTrigger::Scheduled);

        self::assertCount(1, $this->service(FakeLinkAdvisor::class)->calls);
        $sent = $this->service(FakeLinkAdvisor::class)->calls[0] ?? self::fail('Aucun appel à l\'IA.');
        self::assertCount(AiLinkPass::LINK_LIMIT, $sent);
        $newest = $links[AiLinkPass::LINK_LIMIT] ?? self::fail('Lien le plus récent absent.');
        $oldest = $links[0];
        self::assertSame($newest->getId(), array_first($sent)?->getId());
        self::assertTrue($this->reload($oldest)->isUnclassified());
    }

    public function testALinkWithoutProposalFailsAloneAndOthersApply(): void
    {
        $forgotten = $this->link([], ['postedAt' => '+200 years']);
        $kept = $this->link([], ['postedAt' => '+201 years']);
        $this->service(FakeLinkAdvisor::class)->respond(
            /** @param list<Link> $links */
            static function (array $links) use ($kept): LinkAdvice {
                $advice = new LinkAdvice();
                $advice->items[] = FakeLinkAdvisor::item((int) $kept->getId(), [FakeLinkAdvisor::CATEGORY], 'Phrase.');
                self::assertNotEmpty($links);

                return $advice;
            },
        );

        $pass = $this->runner()->run(AiPassTrigger::Scheduled) ?? self::fail('Passage ignoré.');

        self::assertSame(AiPassStatus::Completed, $pass->getStatus());
        self::assertFalse($this->reload($kept)->isUnclassified());
        self::assertTrue($this->reload($forgotten)->isUnclassified());
        self::assertContains('failure', self::entryTypes($pass));
    }

    public function testAiErrorFailsThePassAndLeavesLinksUntouched(): void
    {
        $link = $this->link();
        $this->service(FakeLinkAdvisor::class)->fail('Ollama injoignable.');

        $pass = $this->runner()->run(AiPassTrigger::Scheduled) ?? self::fail('Passage ignoré.');

        self::assertSame(AiPassStatus::Failed, $pass->getStatus());
        self::assertSame('Ollama injoignable.', $pass->getEntries()[0]['detail'] ?? null);
        self::assertTrue($this->reload($link)->isUnclassified());
    }

    public function testOnlyAManualPassReorganizesCategories(): void
    {
        $this->category();
        $this->category();

        $this->runner()->run(AiPassTrigger::Scheduled);
        self::assertSame([], $this->service(FakeTaxonomyAdvisor::class)->calls);

        $this->runner()->run(AiPassTrigger::Manual);
        self::assertCount(1, $this->service(FakeTaxonomyAdvisor::class)->calls);
    }

    public function testManualPassAppliesMergesFromTheTaxonomyAdvice(): void
    {
        $absorbed = $this->category();
        $target = $this->category();
        $absorbedId = (int) $absorbed->getId();
        $this->service(FakeTaxonomyAdvisor::class)->respond(static function () use (
            $absorbedId,
            $target,
        ): TaxonomyAdvice {
            $merge = new CategoryMerge();
            $merge->absorbedId = $absorbedId;
            $merge->targetId = (int) $target->getId();
            $advice = new TaxonomyAdvice();
            $advice->merges[] = $merge;

            return $advice;
        });

        $pass = $this->runner()->run(AiPassTrigger::Manual) ?? self::fail('Passage ignoré.');

        self::assertContains('categories_merged', self::entryTypes($pass));
        self::assertNull($this->service(CategoryRepository::class)->find($absorbedId));
    }

    public function testTaxonomyFailureIsJournaledWithoutFailingThePass(): void
    {
        $this->category();
        $this->category();
        $this->service(FakeTaxonomyAdvisor::class)->fail();

        $pass = $this->runner()->run(AiPassTrigger::Manual) ?? self::fail('Passage ignoré.');

        self::assertSame(AiPassStatus::Completed, $pass->getStatus());
        self::assertContains('Mise en cohérence', array_column($pass->getEntries(), 'label'));
    }

    private function runner(): AiPassRunner
    {
        return $this->service(AiPassRunner::class);
    }
}
