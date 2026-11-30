<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Category;
use App\Entity\Link;

/** Relecture du stock par Claude Code : reclasser, réécrire, supprimer une catégorie vide, sans annonce. */
final class McpReviewTest extends McpTestCase
{
    public function testClaudeCodeReviewsTheWholeStockWithoutAnnouncing(): void
    {
        $this->initialize();
        $misfiled = $this->category();
        $right = $this->category();
        $empty = $this->category();
        $link = $this->link();
        $link->addCategory($misfiled);
        $link->describeByAi('Phrase approximative.');
        $link->markAnnounced(new \DateTimeImmutable('2026-11-01 10:00'));
        $this->entityManager()->flush();

        $started = $this->tool('start_pass');
        self::assertIsInt($started['passId'] ?? null);
        $passId = $started['passId'];
        $row = [];
        foreach (self::listOf($this->tool('list_links', ['limit' => 100])['links'] ?? null) as $item) {
            if (($item['linkId'] ?? null) !== $link->getId()) {
                continue;
            }

            $row = $item;
        }

        self::assertSame('ai', $row['descriptionOrigin'] ?? null);
        self::assertTrue($row['announced'] ?? null);

        self::assertTrue(
            $this->tool('reclassify_link', [
                'passId' => $passId,
                'linkId' => $link->getId(),
                'categories' => [$right->getName()],
            ])['applied'] ?? null,
        );
        self::assertTrue(
            $this->tool('redescribe_link', [
                'passId' => $passId,
                'linkId' => $link->getId(),
                'description' => 'Une phrase juste.',
            ])['applied'] ?? null,
        );
        self::assertTrue(
            $this->tool('delete_category', [
                'passId' => $passId,
                'categoryId' => $empty->getId(),
            ])['applied'] ?? null,
        );
        $summary = $this->tool('finish_pass', ['passId' => $passId]);
        self::assertSame(1, $summary['reclassified'] ?? null);
        self::assertSame(1, $summary['redescribed'] ?? null);
        self::assertSame(1, $summary['category_deleted'] ?? null);

        self::assertNotificationCount(0);
        $entityManager = $this->entityManager();
        $entityManager->clear();
        $saved = $entityManager->find(Link::class, $link->getId()) ?? self::fail('Lien disparu.');
        self::assertSame('Une phrase juste.', $saved->getDescription());
        self::assertSame(
            [$right->getId()],
            $saved
                ->getCategories()
                ->map(static fn(Category $c): ?int => $c->getId())
                ->getValues(),
        );
        self::assertNull($entityManager->find(Category::class, $empty->getId()));
    }
}
