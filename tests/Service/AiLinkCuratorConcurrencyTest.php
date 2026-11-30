<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Service\AiLinkCurator;
use Doctrine\DBAL\Connection;

/** Un membre classe le lien pendant l'appel à l'IA (simulé par une écriture directe en base) : il a la priorité. */
final class AiLinkCuratorConcurrencyTest extends AiTestCase
{
    public function testMemberClassificationDuringThePassWins(): void
    {
        $memberCategory = $this->category();
        $link = $this->link();
        $pass = $this->pass();
        $this->service(Connection::class)->insert('link_category', [
            'link_id' => $link->getId(),
            'category_id' => $memberCategory->getId(),
        ]);

        self::assertFalse($this->curator()->complete($pass, $link, [$this->category()->getName()], 'Phrase.'));

        $saved = $this->reload($link);
        self::assertSame(
            [$memberCategory->getId()],
            $saved
                ->getCategories()
                ->map(static fn(Category $c): ?int => $c->getId())
                ->getValues(),
        );
        self::assertNull($saved->getDescription());
        self::assertFalse($saved->isMarkedAi());
        self::assertSame(['skipped'], self::entryTypes($pass));
    }

    public function testNoCategoryIsCreatedWhenAMemberClassifiedTheLinkMeanwhile(): void
    {
        $link = $this->link();
        $this->service(Connection::class)->insert('link_category', [
            'link_id' => $link->getId(),
            'category_id' => $this->category()->getId(),
        ]);
        $proposed = 'Besoin jamais créé ' . uniqid();

        $this->curator()->complete($this->pass(), $link, [$proposed], null);

        self::assertNull($this->service(CategoryRepository::class)->findOneBy(['name' => $proposed]));
    }

    private function curator(): AiLinkCurator
    {
        return $this->service(AiLinkCurator::class);
    }
}
