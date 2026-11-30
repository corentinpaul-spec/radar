<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\AiPassStatus;
use App\Enum\Type\AiPassTrigger;

/** Passe complète de Claude Code : mêmes règles qu'un passage de Radar, même journal. */
final class McpPassTest extends McpTestCase
{
    public function testClaudeCodeRunsAFullPassUnderRadarRules(): void
    {
        $this->initialize();
        self::assertCount(13, self::listOf($this->rpc('tools/list')['tools'] ?? null));

        $absorbed = $this->category();
        $target = $this->category();
        $link = $this->link();

        $started = $this->tool('start_pass');
        self::assertIsInt($started['passId'] ?? null);
        $passId = $started['passId'];
        $eligible = $this->tool('list_eligible_links', ['limit' => 100]);
        self::assertContains($link->getId(), array_column(self::listOf($eligible['links'] ?? null), 'linkId'));
        self::assertContains($absorbed->getName(), array_column(
            self::listOf($this->tool('list_categories')['categories'] ?? null),
            'name',
        ));

        $classified = $this->tool('classify_link', [
            'passId' => $passId,
            'linkId' => $link->getId(),
            'categories' => [$absorbed->getName()],
            'description' => 'Un outil pour tester une app mobile.',
        ]);
        self::assertTrue($classified['applied'] ?? null);
        $merged = $this->tool('merge_categories', [
            'passId' => $passId,
            'absorbedId' => $absorbed->getId(),
            'targetId' => $target->getId(),
        ]);
        self::assertTrue($merged['applied'] ?? null);
        $summary = $this->tool('finish_pass', ['passId' => $passId]);
        self::assertSame(1, $summary['classified'] ?? null);
        self::assertSame(1, $summary['categories_merged'] ?? null);

        $entityManager = $this->entityManager();
        $entityManager->clear();
        $saved = $entityManager->find(Link::class, $link->getId()) ?? self::fail('Lien disparu.');
        self::assertSame(
            [$target->getId()],
            $saved
                ->getCategories()
                ->map(static fn(Category $c): ?int => $c->getId())
                ->getValues(),
        );
        self::assertTrue($saved->isMarkedAi());
        $pass = $entityManager->find(AiPass::class, $passId) ?? self::fail('Passage disparu.');
        self::assertSame(AiPassTrigger::Mcp, $pass->getTrigger());
        self::assertSame(AiPassStatus::Completed, $pass->getStatus());
    }

    public function testWritesRequireAnOpenMcpPass(): void
    {
        $this->initialize();

        $result = $this->rpc('tools/call', [
            'name' => 'describe_link',
            'arguments' => [
                'passId' => 0,
                'linkId' => (int) $this->link()->getId(),
                'description' => 'Phrase.',
            ],
        ]);

        self::assertTrue($result['isError'] ?? null);
        self::assertStringContainsString(
            'start_pass',
            (string) json_encode($result['content'] ?? null, \JSON_UNESCAPED_UNICODE),
        );
    }
}
