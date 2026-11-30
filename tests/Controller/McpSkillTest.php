<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Enum\Type\SkillOrigin;
use App\Enum\Type\Team;
use PHPUnit\Framework\Attributes\DataProvider;

/** Famille « skill » par Claude Code : marquer, lister filtré, jamais contre la décision d'un membre. */
final class McpSkillTest extends McpTestCase
{
    public function testClaudeCodeMarksSkillsButNeverOverridesAMember(): void
    {
        $this->initialize();
        $category = $this->category();
        $skill = $this->link();
        $skill->addCategory($category);
        $member = $this->link();
        $member->addCategory($category);
        $member->markSkill(false, SkillOrigin::Member);
        $this->entityManager()->flush();

        $started = $this->tool('start_pass');
        self::assertIsInt($started['passId'] ?? null);
        $passId = $started['passId'];
        $eligible = $this->rows($this->tool('list_eligible_links', ['limit' => 100]));
        self::assertContains('skill', self::needs($eligible, $skill->getId()));
        self::assertSame(['autres'], $eligible[(int) $skill->getId()]['families'] ?? null);
        self::assertNotContains('skill', self::needs($eligible, $member->getId()));

        $marked = $this->tool('set_skill', ['passId' => $passId, 'linkId' => $skill->getId(), 'skill' => true]);
        self::assertTrue($marked['applied'] ?? null);
        self::assertSame(['skill_marked'], array_column(self::listOf($marked['journal'] ?? null), 'type'));

        $refused = $this->tool('set_skill', ['passId' => $passId, 'linkId' => $member->getId(), 'skill' => true]);
        self::assertFalse($refused['applied'] ?? null);
        self::assertSame(['skipped'], array_column(self::listOf($refused['journal'] ?? null), 'type'));

        $skills = $this->rows($this->tool('list_links', [
            'family' => 'skill',
            'categoryId' => $category->getId(),
            'query' => (string) $skill->getTitle(),
        ]));
        self::assertSame([$skill->getId()], array_keys($skills));
        self::assertSame(['skill'], $skills[(int) $skill->getId()]['families'] ?? null);
        self::assertSame('ai', $skills[(int) $skill->getId()]['skillOrigin'] ?? null);

        $others = $this->rows($this->tool('list_links', ['family' => 'autres', 'categoryId' => $category->getId()]));
        self::assertSame([$member->getId()], array_keys($others));
        self::assertSame('membre', $others[(int) $member->getId()]['skillOrigin'] ?? null);

        $this->tool('finish_pass', ['passId' => $passId]);
    }

    public function testTeamTypeAndUnclassifiedFiltersAddUp(): void
    {
        $this->initialize();
        $classified = $this->link();
        $category = $this->category();
        $category->setTeam(Team::Qa);
        $classified->addCategory($category);
        $unclassified = $this->link();
        $this->entityManager()->flush();
        $classifiedTitle = (string) $classified->getTitle();
        $unclassifiedTitle = (string) $unclassified->getTitle();

        $matching = $this->tool('list_links', ['team' => 'qa', 'type' => 'article', 'query' => $classifiedTitle]);
        self::assertSame([$classified->getId()], array_keys($this->rows($matching)));
        $otherType = $this->tool('list_links', ['team' => 'qa', 'type' => 'github', 'query' => $classifiedTitle]);
        self::assertSame([], $this->rows($otherType));
        $otherTeam = $this->tool('list_links', ['team' => 'produit', 'query' => $classifiedTitle]);
        self::assertSame([], $this->rows($otherTeam));

        $toClassify = $this->tool('list_links', ['unclassified' => true, 'query' => $unclassifiedTitle]);
        self::assertSame([$unclassified->getId()], array_keys($this->rows($toClassify)));
        $alreadyClassified = $this->tool('list_links', ['unclassified' => true, 'query' => $classifiedTitle]);
        self::assertSame([], $this->rows($alreadyClassified));
    }

    /** @param array<string, mixed> $arguments */
    #[DataProvider('unknownFilters')]
    public function testAnUnknownFilterValueIsAToolError(array $arguments): void
    {
        $this->initialize();

        $result = $this->rpc('tools/call', ['name' => 'list_links', 'arguments' => (object) $arguments]);

        self::assertTrue($result['isError'] ?? null);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function unknownFilters(): iterable
    {
        yield 'famille' => [['family' => 'podcast']];
        yield 'type' => [['type' => 'rss']];
        yield 'équipe' => [['team' => 'compta']];
        yield 'catégorie' => [['categoryId' => 999_999]];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return array<array-key, mixed>
     */
    private static function needs(array $rows, ?int $linkId): array
    {
        $row = $rows[(int) $linkId] ?? [];
        self::assertIsArray($row['needs'] ?? null);

        return $row['needs'];
    }

    /**
     * @param array<string, mixed> $result
     *
     * @return array<int, array<string, mixed>> lignes par identifiant de lien
     */
    private function rows(array $result): array
    {
        $rows = [];
        foreach (self::listOf($result['links'] ?? null) as $row) {
            self::assertIsInt($row['linkId'] ?? null);
            $rows[$row['linkId']] = $row;
        }

        return $rows;
    }
}
