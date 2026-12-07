<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AnnouncementChannel;
use App\Entity\WeeklyTop;
use App\Enum\Type\AnnouncementTarget;
use App\Message\SendAnnouncement;
use App\Repository\AnnouncementRuleRepository;
use App\Repository\UserRepository;
use App\Repository\WeeklyTopRepository;
use App\Service\LinkLiker;
use App\Service\WeeklyTopCard;
use App\Service\WeeklyTopSender;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Top de la semaine précédente, sur la base de test. La semaine est prise dans 50 ans : seuls les liens de ce test y
 * tombent, et `AiTestCase` les supprime.
 */
final class WeeklyTopSenderTest extends AiTestCase
{
    use AnnouncementDoubles;

    /** @var list<SendAnnouncement> */
    private array $sent = [];

    #[\Override]
    protected function tearDown(): void
    {
        $this
            ->entityManager()
            ->createQuery('DELETE FROM ' . WeeklyTop::class . ' w WHERE w.weekStart > :future')
            ->setParameter('future', new \DateTimeImmutable('+10 years'))
            ->execute();
        // Les « j'aime » suivis par Doctrine pointeraient vers le premier lien supprimé par le nettoyage.
        $this->entityManager()->clear();

        parent::tearDown();
    }

    public function testKeepsLikedLinksOfThePreviousWeekOnly(): void
    {
        $most = $this->linkOn(3, likes: 2);
        $first = $this->linkOn(1, likes: 1);
        $second = $this->linkOn(2, likes: 1);
        $this->linkOn(4, likes: 0);
        $this->linkOn(5, likes: 2, seeded: true);
        // Le lundi de l'envoi ouvre la semaine en cours, la veille du début de la semaine couverte la précède.
        $this->linkOn(7, likes: 2);
        $this->linkOn(-1, likes: 2);

        $this->sender(self::testChannel())->send();

        self::assertSame([$most, $first, $second], $this->sentTitles());
    }

    public function testSendsAtMostFiveLinks(): void
    {
        $titles = array_map(fn(int $day): string => $this->linkOn($day, likes: 1), [0, 1, 2, 3, 4, 5]);

        $this->sender(self::testChannel())->send();

        self::assertSame(\array_slice($titles, offset: 0, length: WeeklyTopSender::SIZE), $this->sentTitles());
    }

    public function testSendsTheWeekOnlyOnce(): void
    {
        $this->linkOn(1, likes: 1);

        $this->sender(self::testChannel())->send();
        $this->sender(self::testChannel())->send();

        self::assertCount(1, $this->sent);
    }

    public function testSendsNothingWithoutLikes(): void
    {
        $this->linkOn(1, likes: 0);

        $this->sender(self::testChannel())->send();

        self::assertSame([], $this->sent);
        self::assertSame(0, $this->service(WeeklyTopRepository::class)->count([
            'weekStart' => $this->monday()->modify('-1 week'),
        ]));
    }

    public function testSendsNothingWhenTheWeeklyTopIsDisabled(): void
    {
        $this->linkOn(1, likes: 1);

        $this->sender(null)->send();

        self::assertSame([], $this->sent);
    }

    /** @param ?AnnouncementChannel $channel channel de la règle du top, `null` : top désactivé */
    private function sender(?AnnouncementChannel $channel): WeeklyTopSender
    {
        // Seule la règle du top mène à un channel : le top ne doit pas suivre le channel par défaut.
        $rules = $this->createStub(AnnouncementRuleRepository::class);
        $rules
            ->method('findChannelFor')
            ->willReturnCallback(
                static fn(AnnouncementTarget $target): ?AnnouncementChannel => AnnouncementTarget::WeeklyTop === $target
                    ? $channel
                    : null,
            );
        $bus = $this->createStub(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(function (object $message): Envelope {
            self::assertInstanceOf(SendAnnouncement::class, $message);
            $this->sent[] = $message;

            return new Envelope($message);
        });

        return new WeeklyTopSender(
            $rules,
            $this->service(WeeklyTopRepository::class),
            $this->service(WeeklyTopCard::class),
            $bus,
            new MockClock($this->monday()->setTime(hour: 10, minute: 0)),
        );
    }

    /** Lundi de l'envoi, dans 50 ans. */
    private function monday(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('+50 years', new \DateTimeZone('Europe/Paris'))
            ->modify('monday this week')
            ->setTime(hour: 0, minute: 0);
    }

    /** @return string titre du lien, posté `$day` jours après le début de la semaine couverte */
    private function linkOn(int $day, int $likes, bool $seeded = false): string
    {
        $title = sprintf('Top %d %s', $day, uniqid());
        $link = $this->link(state: [
            'title' => $title,
            'seeded' => $seeded,
            'postedAt' => $this
                ->monday()
                ->modify(sprintf('%+d days 12:00', $day - 7))
                ->format('Y-m-d H:i'),
        ]);
        $members = ['admin@example.com', 'karim@example.com'];
        foreach (\array_slice($members, offset: 0, length: $likes) as $email) {
            $this->service(LinkLiker::class)->like(
                $link,
                $this->service(UserRepository::class)->findOneByEmail($email) ?? self::fail('Compte absent.'),
            );
        }

        return $title;
    }

    /** @return list<string> titres envoyés, dans l'ordre de la carte */
    private function sentTitles(): array
    {
        self::assertCount(1, $this->sent);
        $sent = $this->sent[0] ?? self::fail('Aucun top envoyé.');
        $json = (string) json_encode(
            $sent->message->getOptions()?->toArray(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
        $matches = [];
        preg_match_all('~<b>(Top -?\d+ \w+)</b>~u', $json, $matches);

        return array_values($matches[1] ?? []);
    }
}
