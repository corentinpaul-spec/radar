<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AnnouncementChannel;
use App\Entity\AnnouncementRule;
use App\Enum\Type\AnnouncementTarget;
use App\Exception\DefaultChannelRemovalException;
use App\Form\Model\AnnouncementChannelSubmission;
use App\Repository\AnnouncementChannelRepository;
use App\Repository\AnnouncementRuleRepository;
use App\Service\AnnouncementChannelManager;
use App\Service\AnnouncementChannelTransportFactory;
use App\Service\GoogleChatWebhook;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Notifier\Transport;

final class AnnouncementChannelManagerTest extends TestCase
{
    public function testTheFirstChannelBecomesTheDefault(): void
    {
        $rules = $this->createMock(AnnouncementRuleRepository::class);
        $rules->method('findChannelFor')->willReturn(null);
        $rules
            ->expects($this->once())
            ->method('persist')
            ->with(self::callback(
                static fn(AnnouncementRule $rule): bool => (
                    AnnouncementTarget::General === $rule->getTarget()
                    && 'Veille' === $rule->getChannel()->getName()
                ),
            ));

        $this->manager($rules)->create($this->submission('Veille'));
    }

    public function testNextChannelsLeaveTheDefaultInPlace(): void
    {
        $rules = $this->createMock(AnnouncementRuleRepository::class);
        $rules->method('findChannelFor')->willReturn($this->channel('Défaut'));
        $rules->expects($this->never())->method('persist');

        $this->manager($rules)->create($this->submission('Vidéos'));
    }

    public function testTheDefaultChannelCannotBeRemoved(): void
    {
        $default = $this->channel('Défaut');
        $rules = $this->createStub(AnnouncementRuleRepository::class);
        $rules->method('findChannelFor')->willReturn($default);

        $this->expectException(DefaultChannelRemovalException::class);

        $this->manager($rules)->remove($default);
    }

    public function testRoutingNeverTouchesTheDefault(): void
    {
        $general = new AnnouncementRule(AnnouncementTarget::General, $this->channel('Défaut'));
        $rules = $this->createMock(AnnouncementRuleRepository::class);
        $rules->method('findAllIndexedByTarget')->willReturn(['general' => $general]);
        $rules->expects($this->never())->method('delete');

        $this->manager($rules)->route([]);

        self::assertSame('Défaut', $general->getChannel()->getName());
    }

    public function testRoutingNeitherShowsNorTouchesTheWeeklyTop(): void
    {
        $weeklyTop = new AnnouncementRule(AnnouncementTarget::WeeklyTop, $this->channel('Top'));
        $rules = $this->createMock(AnnouncementRuleRepository::class);
        $rules->method('findAllIndexedByTarget')->willReturn(['weekly_top' => $weeklyTop]);
        $rules->expects($this->never())->method('delete');

        $manager = $this->manager($rules);
        $manager->route([]);

        self::assertArrayNotHasKey('weekly_top', $manager->routing());
    }

    public function testEnablingTheWeeklyTopCreatesItsRule(): void
    {
        $rules = $this->createMock(AnnouncementRuleRepository::class);
        $rules->method('findAllIndexedByTarget')->willReturn([]);
        $rules
            ->expects($this->once())
            ->method('persist')
            ->with(self::callback(
                static fn(AnnouncementRule $rule): bool => (
                    AnnouncementTarget::WeeklyTop === $rule->getTarget()
                    && 'Top' === $rule->getChannel()->getName()
                ),
            ));

        $this->manager($rules)->setWeeklyTop($this->channel('Top'));
    }

    public function testDisablingTheWeeklyTopRemovesItsRule(): void
    {
        $weeklyTop = new AnnouncementRule(AnnouncementTarget::WeeklyTop, $this->channel('Top'));
        $rules = $this->createMock(AnnouncementRuleRepository::class);
        $rules->method('findAllIndexedByTarget')->willReturn(['weekly_top' => $weeklyTop]);
        $rules->expects($this->once())->method('delete')->with($weeklyTop);

        $this->manager($rules)->setWeeklyTop(null);
    }

    private function manager(AnnouncementRuleRepository $rules): AnnouncementChannelManager
    {
        return new AnnouncementChannelManager(
            $this->createStub(AnnouncementChannelRepository::class),
            $rules,
            new AnnouncementChannelTransportFactory(new Transport([])),
            new MockClock(),
        );
    }

    private function submission(string $name): AnnouncementChannelSubmission
    {
        $submission = new AnnouncementChannelSubmission();
        $submission->name = $name;
        $submission->webhookUrl = 'https://chat.googleapis.com/v1/spaces/TEST/messages?key=cle&token=jeton';

        return $submission;
    }

    private function channel(string $name): AnnouncementChannel
    {
        return new AnnouncementChannel(
            $name,
            GoogleChatWebhook::fromUrl('https://chat.googleapis.com/v1/spaces/TEST/messages?key=cle&token=jeton'),
            new \DateTimeImmutable(),
        );
    }
}
