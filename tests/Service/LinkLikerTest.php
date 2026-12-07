<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\User;
use App\Exception\OwnLinkLikeException;
use App\Repository\LinkLikeRepository;
use App\Repository\UserRepository;
use App\Service\LinkLiker;

final class LinkLikerTest extends AiTestCase
{
    public function testALikeCountsOnceEvenWhenRepeated(): void
    {
        $link = $this->link();

        $this->liker()->like($link, $this->member('admin@example.com'));
        $this->liker()->like($link, $this->member('admin@example.com'));

        self::assertSame(1, $this->reload($link)->getLikeCount());
        self::assertSame(1, $this->service(LinkLikeRepository::class)->count(['link' => $link->getId()]));
    }

    public function testEachMemberAddsALike(): void
    {
        $link = $this->link();

        $this->liker()->like($link, $this->member('admin@example.com'));
        $this->liker()->like($link, $this->member('karim@example.com'));

        self::assertSame(2, $this->reload($link)->getLikeCount());
    }

    public function testUnlikeRemovesTheLikeAndIgnoresAMissingOne(): void
    {
        $link = $this->link();
        $this->liker()->like($link, $this->member('admin@example.com'));

        $this->liker()->unlike($link, $this->member('admin@example.com'));
        $this->liker()->unlike($link, $this->member('admin@example.com'));

        self::assertSame(0, $this->reload($link)->getLikeCount());
    }

    public function testThePosterCannotLikeTheirOwnLink(): void
    {
        $link = $this->link();

        try {
            $this->liker()->like($link, $this->member('marie@example.com'));
            self::fail('Le posteur a pu aimer son propre lien.');
        } catch (OwnLinkLikeException) {
            self::assertSame(0, $this->reload($link)->getLikeCount());
        }
    }

    public function testAnUnclassifiedOrSeededLinkCanBeLiked(): void
    {
        $unclassified = $this->link();
        $seeded = $this->link(state: ['seeded' => true]);

        $this->liker()->like($unclassified, $this->member('admin@example.com'));
        $this->liker()->like($seeded, $this->member('admin@example.com'));

        self::assertSame(1, $this->reload($unclassified)->getLikeCount());
        self::assertSame(1, $this->reload($seeded)->getLikeCount());
    }

    private function liker(): LinkLiker
    {
        return $this->service(LinkLiker::class);
    }

    private function member(string $email): User
    {
        return $this->service(UserRepository::class)->findOneByEmail($email) ?? self::fail('Compte absent.');
    }
}
