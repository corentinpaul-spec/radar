<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Ai\LinkAdvice;
use App\Entity\AiPass;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassTrigger;
use App\Repository\AiPassRepository;
use App\Service\AiPassJournal;
use App\Service\AiRadarPasses;
use App\Tests\Ai\FakeLinkAdvisor;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * Lancement et journal des passages de l'IA. En test, le passage s'exécute dans la requête (transport synchrone) :
 * l'IA simulée n'y propose rien, pour ne pas toucher aux liens des autres tests.
 */
final class AdminAiPassControllerTest extends AdminLinkListWebTestCase
{
    #[\Override]
    protected function tearDown(): void
    {
        if (null !== self::$kernel) {
            $this
                ->service(EntityManagerInterface::class)
                ->createQuery('DELETE FROM ' . AiPass::class . ' p')
                ->execute();
        }

        parent::tearDown();
    }

    public function testPermanentAdminLaunchesAPassFromTheLinkListAndSeesItInTheJournal(): void
    {
        $client = $this->permanentAdminClient();
        $crawler = $client->request('GET', '/admin/liens');
        self::assertSelectorExists('[data-test="ai-pass-journal"]');

        $client->submit($crawler->filter('[data-test="ai-pass-launch-form"]')->form());

        self::assertResponseRedirects('/admin/passages');
        $client->followRedirect();
        self::assertSelectorTextContains('[role="alert"]', 'Passage lancé');
        self::assertSelectorTextContains('[data-test="ai-pass-row"] [data-test="ai-pass-trigger"]', 'Manuel');
        self::assertSelectorTextContains('[data-test="ai-pass-row"] [data-test="ai-pass-status"]', 'Terminé');

        $client->click($client->getCrawler()->filter('[data-test="ai-pass-link"]')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-test="ai-pass-entries"]');
    }

    public function testLaunchIsRefusedWhileAPassRunsOrWaitsInTheQueue(): void
    {
        $client = $this->permanentAdminClient();
        $radarPasses = $this->service(AiRadarPasses::class);
        $queued = $radarPasses->queue(AiPassTrigger::Manual);
        $before = \count($this->service(AiPassRepository::class)->findAll());

        $this->launch($client);
        self::assertSelectorTextContains('[role="alert"]', 'Passage en cours');
        self::assertCount($before, $this->service(AiPassRepository::class)->findAll());

        // La requête a vidé l'EntityManager : le passage se relit avant d'être modifié.
        $queued = $this->service(AiPassRepository::class)->find((int) $queued->getId()) ?? self::fail(
            'Passage disparu.',
        );
        $queued->skip('Clos par le test.', new \DateTimeImmutable());
        $this->service(AiPassRepository::class)->save($queued);
        $lock = $radarPasses->lock();
        $lock->acquire();
        try {
            $this->launch($client);
            self::assertSelectorTextContains('[role="alert"]', 'Passage en cours');
        } finally {
            $lock->release();
        }

        self::assertCount($before, $this->service(AiPassRepository::class)->findAll());
    }

    public function testJournalDetailsEntriesAndShowsAnIdleMcpPassAsInterrupted(): void
    {
        $client = $this->permanentAdminClient();
        $pass = $this->service(AiPassJournal::class)->start(AiPassTrigger::Mcp);
        $pass->record(
            AiPassEntryType::Classified,
            'Maestro',
            'Tester une app mobile',
            new \DateTimeImmutable('-2 hours'),
        );
        $this->service(AiPassRepository::class)->save($pass);

        $client->request('GET', sprintf('/admin/passages/%d', (int) $pass->getId()));

        self::assertResponseIsSuccessful();
        self::assertSelectorTextSame('[data-test="ai-pass-status"]', 'Interrompu');
        self::assertSelectorTextContains('[data-test="ai-pass-trigger"]', 'Claude Code');
        self::assertSelectorTextContains('[data-test="ai-pass-entry"][data-entry-type="classified"]', 'Maestro');
        self::assertSelectorTextContains('[data-test="ai-pass-count-classified"]', '1');
    }

    public function testOnlyThePermanentAdminReachesPasses(): void
    {
        $client = $this->statusAdminClient();
        $client->request('GET', '/admin/passages');
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', '/admin/passages/lancer');
        self::assertResponseStatusCodeSame(403);

        $this->memberClient($client);
        $client->request('GET', '/admin/passages');
        self::assertResponseStatusCodeSame(403);
    }

    public function testLaunchWithoutValidCsrfTokenIsRefused(): void
    {
        $client = $this->permanentAdminClient();
        $client->request('GET', '/admin/passages');
        $before = \count($this->service(AiPassRepository::class)->findAll());

        $client->request('POST', '/admin/passages/lancer', ['_token' => 'faux']);

        // Un jeton CSRF invalide est une erreur d'authentification : le firewall renvoie vers la connexion.
        self::assertResponseRedirects('http://localhost/login');
        self::assertCount($before, $this->service(AiPassRepository::class)->findAll());
    }

    private function launch(KernelBrowser $client): void
    {
        $crawler = $client->request('GET', '/admin/passages');
        $client->submit($crawler->filter('[data-test="ai-pass-launch-form"]')->form());
        $client->followRedirect();
    }

    private function permanentAdminClient(): KernelBrowser
    {
        $client = $this->loggedClient();
        $client->disableReboot();
        $this->service(FakeLinkAdvisor::class)->respond(static fn(): LinkAdvice => new LinkAdvice());

        return $client;
    }
}
