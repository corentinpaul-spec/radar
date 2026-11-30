<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Entity\Source;
use App\Enum\Type\Team;
use App\Repository\CategoryRepository;
use App\Service\CategoryMerger;

final class CategoryMergerTest extends AiTestCase
{
    public function testMovesLinksAndSourcesThenRemovesTheAbsorbedCategory(): void
    {
        $absorbed = $this->category();
        $target = $this->category();
        $link = $this->link([$absorbed]);
        $source = new Source('https://example.com/feed/' . uniqid(), 'Flux', [$absorbed], new \DateTimeImmutable());
        $this->entityManager()->persist($source);
        $this->entityManager()->flush();
        $absorbedId = (int) $absorbed->getId();

        self::assertSame(1, $this->merger()->merge($absorbed, $target));

        self::assertSame([$target->getId()], self::ids($this->reload($link)->getCategories()->getValues()));
        $savedSource = $this->entityManager()->find(Source::class, $source->getId()) ?? self::fail('Source disparue.');
        self::assertSame([$target->getId()], self::ids($savedSource->getCategories()->getValues()));
        self::assertNull($this->service(CategoryRepository::class)->find($absorbedId));
    }

    public function testALinkCarryingBothCategoriesKeepsOnlyTheTarget(): void
    {
        $absorbed = $this->category();
        $target = $this->category();
        $other = $this->category();
        $link = $this->link([$absorbed, $target, $other]);

        $this->merger()->merge($absorbed, $target);

        self::assertEqualsCanonicalizing(
            [$target->getId(), $other->getId()],
            self::ids($this->reload($link)->getCategories()->getValues()),
        );
    }

    public function testTargetWithoutTeamInheritsTheAbsorbedTeam(): void
    {
        $absorbed = $this->category();
        $absorbed->setTeam(Team::Development);
        $target = $this->category();

        $this->merger()->merge($absorbed, $target);

        self::assertSame(Team::Development, $target->getTeam());
    }

    public function testTargetKeepsItsOwnTeam(): void
    {
        $absorbed = $this->category();
        $absorbed->setTeam(Team::Development);
        $target = $this->category();
        $target->setTeam(Team::Product);

        $this->merger()->merge($absorbed, $target);

        self::assertSame(Team::Product, $target->getTeam());
    }

    public function testRefusesToMergeACategoryWithItself(): void
    {
        $category = $this->category();

        $this->expectException(\LogicException::class);

        $this->merger()->merge($category, $category);
    }

    private function merger(): CategoryMerger
    {
        return $this->service(CategoryMerger::class);
    }

    /**
     * @param list<Category> $categories
     *
     * @return list<int|null>
     */
    private static function ids(array $categories): array
    {
        return array_map(static fn(Category $category): ?int => $category->getId(), $categories);
    }
}
