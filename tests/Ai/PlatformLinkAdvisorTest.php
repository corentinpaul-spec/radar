<?php

declare(strict_types=1);

namespace App\Tests\Ai;

use App\Ai\AiAdvisorException;
use App\Ai\PlatformLinkAdvisor;
use App\Ai\StructuredInvoker;
use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\SkillOrigin;
use App\Enum\Type\SourceType;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Platform\Capability;
use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\ModelCatalog\FallbackModelCatalog;
use Symfony\AI\Platform\StructuredOutput\PlatformSubscriber;
use Symfony\AI\Platform\Test\MockPlatformFactory;
use Symfony\Component\EventDispatcher\EventDispatcher;

final class PlatformLinkAdvisorTest extends TestCase
{
    /** @var list<string> */
    private array $payloads = [];

    public function testSendsCategoriesAndLinksAndConvertsTheAnswer(): void
    {
        $advice = $this->advisor(
            '{"items":[{"linkId":7,"categories":["Tester une app mobile"],"description":"Un outil de test."}]}',
        )->advise([$this->link(7)], ['Tester une app mobile']);

        self::assertCount(1, $advice->items);
        $item = $advice->items[0] ?? self::fail('Aucune proposition.');
        self::assertSame(7, $item->linkId);
        self::assertSame(['Tester une app mobile'], $item->categories);
        self::assertSame('Un outil de test.', $item->description);
        $sent = implode("\n", $this->payloads);
        self::assertStringContainsString('Tester une app mobile', $sent);
        self::assertStringContainsString('Maestro', $sent);
        self::assertStringContainsString('Pour nos tests iOS', $sent);
        self::assertStringContainsString('categories', $sent);
    }

    public function testAsksWhetherALinkIsASkillOnlyUntilSomeoneDecided(): void
    {
        $toExamine = $this->link(7);
        $decided = $this->link(8);
        $decided->markSkill(false, SkillOrigin::Member);

        $advice = $this->advisor('{"items":[{"linkId":7,"categories":[],"description":null,"skill":true}]}')->advise([
            $toExamine,
            $decided,
        ], []);

        self::assertTrue(($advice->items[0] ?? self::fail('Aucune proposition.'))->skill);
        $sent = implode("\n", $this->payloads);
        self::assertStringContainsString(
            '\\"linkId\\":7,\\"needs\\":[\\"categories\\",\\"description\\",\\"skill\\"]',
            $sent,
        );
        self::assertStringContainsString('\\"linkId\\":8,\\"needs\\":[\\"categories\\",\\"description\\"]', $sent);
    }

    public function testUnreadableAnswerBecomesAnAdvisorError(): void
    {
        $this->expectException(AiAdvisorException::class);

        $this->advisor('pas du JSON')->advise([$this->link(7)], []);
    }

    public function testMissingModelIsAnAdvisorError(): void
    {
        try {
            $this->advisor('{}', '')->advise([$this->link(7)], []);
            self::fail('Un modèle vide aurait dû être refusé.');
        } catch (AiAdvisorException $exception) {
            self::assertStringContainsString('IA non configurée', $exception->getMessage());
        }
    }

    private function advisor(string $answer, string $model = 'test-model'): PlatformLinkAdvisor
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new PlatformSubscriber());
        $catalog = new FallbackModelCatalog();
        $platform = MockPlatformFactory::createPlatform(
            /** @param array<array-key, mixed>|string|object $payload */
            function (Model $model, array|string|object $payload) use ($answer): string {
                self::assertTrue($model->supports(Capability::OUTPUT_STRUCTURED));
                $this->payloads[] = json_encode($payload, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);

                return $answer;
            },
            $catalog,
            eventDispatcher: $dispatcher,
        );

        return new PlatformLinkAdvisor(new StructuredInvoker($platform), $model);
    }

    private function link(int $id): Link
    {
        $link = new Link(
            'https://maestro.dev',
            'https://maestro.dev',
            [],
            new User()->setEmail('marie@example.com'),
            new \DateTimeImmutable(),
            SourceType::Article,
            'Pour nos tests iOS',
        );
        new \ReflectionProperty(Link::class, 'id')->setValue($link, $id);
        new \ReflectionProperty(Link::class, 'title')->setValue($link, 'Maestro');

        return $link;
    }
}
