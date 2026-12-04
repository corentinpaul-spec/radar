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
use App\Enum\Type\SkillOrigin;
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

    /** Lots de dix : une page piégée n'oriente que les neuf autres liens de son appel. */
    public function testSendsAtMostThirtyLinksMostRecentFirstInBatchesOfTen(): void
    {
        $links = [];
        for ($i = 0; $i <= AiLinkPass::LINK_LIMIT; ++$i) {
            $links[] = $this->link([], ['postedAt' => sprintf('+%d years', 100 + $i)]);
        }

        $this->runner()->run(AiPassTrigger::Scheduled);

        $calls = $this->service(FakeLinkAdvisor::class)->calls;
        self::assertSame(
            array_fill(0, AiLinkPass::LINK_LIMIT / AiLinkPass::BATCH_SIZE, AiLinkPass::BATCH_SIZE),
            array_map(count(...), $calls),
        );
        $sent = $calls[0] ?? self::fail('Aucun appel à l\'IA.');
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

    /**
     * Un lien déjà classé et décrit ne passe qu'après les liens à compléter, y compris ceux laissés par d'autres tests :
     * autant de passages que nécessaire pour l'atteindre.
     */
    public function testExaminesSkillsWithoutSkippingCompleteLinks(): void
    {
        $category = $this->category();
        $skill = $this->link([$category], [
            'url' => 'https://github.com/acme/skills-' . uniqid(),
            'description' => 'Décrit.',
            'postedAt' => '+300 years',
        ]);
        $article = $this->link([$category], ['description' => 'Décrit.', 'postedAt' => '+299 years']);

        $types = [];
        $skipped = [];
        for ($run = 0; $run < 20 && null === $this->reload($article)->getSkillOrigin(); ++$run) {
            $pass = $this->runner()->run(AiPassTrigger::Scheduled) ?? self::fail('Passage ignoré.');
            self::assertSame(AiPassStatus::Completed, $pass->getStatus());
            foreach ($pass->getEntries() as $entry) {
                $types[] = $entry['type'];
                if ('skipped' === $entry['type']) {
                    $skipped[] = $entry['label'];
                }
            }
        }

        self::assertTrue($this->reload($skill)->isSkill());
        $examined = $this->reload($article);
        self::assertFalse($examined->isSkill());
        self::assertSame(SkillOrigin::Ai, $examined->getSkillOrigin());
        self::assertSame('Décrit.', $examined->getDescription());
        self::assertNotContains($skill->getTitle(), $skipped);
        self::assertNotContains($article->getTitle(), $skipped);
        self::assertContains('skill_marked', $types);
    }

    public function testAMissingSkillAnswerIsAFailureForThatLink(): void
    {
        $link = $this->link([$this->category()], ['postedAt' => '+310 years']);
        $this->service(FakeLinkAdvisor::class)->respond(
            /** @param list<Link> $links */
            static function (array $links) use ($link): LinkAdvice {
                $advice = new LinkAdvice();
                $advice->items[] = FakeLinkAdvisor::item((int) $link->getId(), [], null);
                self::assertNotEmpty($links);

                return $advice;
            },
        );

        $pass = $this->runner()->run(AiPassTrigger::Scheduled) ?? self::fail('Passage ignoré.');

        self::assertNull($this->reload($link)->getSkillOrigin());
        self::assertContains('L\'IA n\'a pas dit si ce lien est une skill.', array_column(
            $pass->getEntries(),
            'detail',
        ));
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
