<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\SourceType;
use App\Exception\LinkAlreadyClassifiedException;
use App\Exception\LinkUnclassifiedException;
use App\Repository\LinkRepository;
use App\Service\LinkAnnouncementCard;
use App\Service\LinkAnnouncer;
use App\Service\LinkClassifier;
use App\Service\LinkLocks;
use App\Service\LinkManager;
use App\Service\LinkUrlAnalyzer;
use App\Service\Preview\LinkBannerStore;
use App\Service\Preview\LinkPreview;
use App\Twig\LinkExtension;
use Doctrine\ORM\EntityManagerInterface;
use League\Flysystem\Filesystem;
use League\Flysystem\InMemory\InMemoryFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Lock\Store\InMemoryStore;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Notifier\ChatterInterface;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class LinkClassifierTest extends TestCase
{
    /** @var list<ChatMessage> */
    private array $sent = [];

    public function testFirstClassificationAnnouncesALinkWhosePreviewIsReady(): void
    {
        $link = $this->unclassifiedLink();
        $link->applyPreview(new LinkPreview(), null, null, new \DateTimeImmutable());
        $mobile = $this->category('Tester une app mobile');

        $this->classifier()->classify($link, [$mobile]);

        self::assertSame([$mobile], array_values($link->getCategories()->toArray()));
        self::assertCount(1, $this->sent);
        self::assertNotNull($link->getAnnouncedAt());
    }

    public function testPendingPreviewLeavesTheAnnouncementToThePreviewHandler(): void
    {
        $link = $this->unclassifiedLink();

        $this->classifier()->classify($link, [$this->category('Choisir un ORM')]);

        self::assertFalse($link->isUnclassified());
        self::assertSame([], $this->sent);
        self::assertNull($link->getAnnouncedAt());
    }

    public function testAlreadyClassifiedLinkIsRefusedAndUntouched(): void
    {
        $orm = $this->category('Choisir un ORM');
        $link = $this->unclassifiedLink();
        $link->addCategory($orm);

        try {
            $this->classifier()->classify($link, [$this->category('Tester une app mobile')]);
            self::fail('Un lien déjà classé aurait dû être refusé.');
        } catch (LinkAlreadyClassifiedException) {
            self::assertSame([$orm], array_values($link->getCategories()->toArray()));
        }
    }

    public function testCompletingAnUnclassifiedDuplicateCountsAsItsFirstClassification(): void
    {
        $link = $this->unclassifiedLink();
        $link->applyPreview(new LinkPreview(), null, null, new \DateTimeImmutable());

        $this->classifier()->complete($link, [$this->category('Outils QA')]);

        self::assertCount(1, $this->sent);
    }

    public function testUnclassifiedLinkCannotBeReannounced(): void
    {
        $link = $this->unclassifiedLink();
        $link->applyPreview(new LinkPreview(), null, null, new \DateTimeImmutable());

        $this->expectException(LinkUnclassifiedException::class);

        $this->manager()->reannounce($link);
    }

    public function testLinkClassifiedByAnotherMemberMeanwhileIsRefusedWithoutSecondAnnouncement(): void
    {
        $link = $this->unclassifiedLink();
        $link->applyPreview(new LinkPreview(), null, null, new \DateTimeImmutable());
        $orm = $this->category('Choisir un ORM');
        // Relu sous le verrou : un autre membre a classé le lien après son chargement par cette requête.
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager
            ->method('refresh')
            ->willReturnCallback(static function (Link $refreshed) use ($orm): void {
                $refreshed->addCategory($orm);
            });

        try {
            $this->classifier($entityManager)->classify($link, [$this->category('Tester une app mobile')]);
            self::fail('Un lien classé entre-temps aurait dû être refusé.');
        } catch (LinkAlreadyClassifiedException) {
            self::assertSame([$orm], array_values($link->getCategories()->toArray()));
            self::assertSame([], $this->sent);
        }
    }

    private function classifier(?EntityManagerInterface $entityManager = null, ?LinkLocks $locks = null): LinkClassifier
    {
        return new LinkClassifier(
            $this->manager(),
            $entityManager ?? $this->createStub(EntityManagerInterface::class),
            $locks ?? new LinkLocks(new LockFactory(new InMemoryStore())),
            new MockClock(),
        );
    }

    private function manager(): LinkManager
    {
        $chatter = $this->createStub(ChatterInterface::class);
        $chatter
            ->method('send')
            ->willReturnCallback(function (ChatMessage $message): null {
                $this->sent[] = $message;

                return null;
            });
        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('https://radar.example/');

        return new LinkManager(
            $this->createStub(LinkRepository::class),
            new LinkUrlAnalyzer(),
            new MockClock(),
            $this->createStub(MessageBusInterface::class),
            new LinkAnnouncer(
                $chatter,
                new LinkAnnouncementCard($urlGenerator, new LinkExtension()),
                new MockClock(),
                new LinkBannerStore(new Filesystem(new InMemoryFilesystemAdapter()), new NullLogger(), 'secret'),
            ),
        );
    }

    private function category(string $name): Category
    {
        return new Category($name, new \DateTimeImmutable('2026-01-01'));
    }

    private function unclassifiedLink(): Link
    {
        return new Link(
            'https://maestro.dev',
            'https://maestro.dev',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
        );
    }
}
