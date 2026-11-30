<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AiPass;
use App\Enum\Type\AiPassEntryType;
use App\Enum\Type\AiPassTrigger;
use App\Message\RunAiPass;
use App\Repository\AiPassRepository;
use App\Security\AdminVoter;
use App\Service\AiRadarPasses;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(AdminVoter::PERMANENT_ADMIN)]
#[Route(path: '/admin/passages')]
final class AdminAiPassController extends AbstractController
{
    private const int JOURNAL_SIZE = 50;

    public function __construct(
        private readonly ClockInterface $clock,
    ) {}

    #[Route(path: '', name: 'app_admin_ai_pass_index', methods: ['GET'])]
    public function index(AiPassRepository $passRepository): Response
    {
        return $this->render('admin_ai_pass/index.html.twig', [
            'passes' => $passRepository->findLatest(self::JOURNAL_SIZE),
            'entryTypes' => AiPassEntryType::cases(),
            'now' => $this->clock->now(),
        ]);
    }

    #[Route(path: '/{id}', name: 'app_admin_ai_pass_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(AiPass $pass): Response
    {
        return $this->render('admin_ai_pass/show.html.twig', [
            'pass' => $pass,
            'entryTypes' => AiPassEntryType::cases(),
            'now' => $this->clock->now(),
        ]);
    }

    #[Route(path: '/lancer', name: 'app_admin_ai_pass_launch', methods: ['POST'])]
    #[IsCsrfTokenValid('ai-pass-launch')]
    public function launch(AiRadarPasses $radarPasses, MessageBusInterface $messageBus): Response
    {
        if ($radarPasses->isBusy()) {
            $this->addFlash('error', 'Passage en cours : attendez sa fin pour en lancer un autre.');

            return $this->redirectToRoute('app_admin_ai_pass_index');
        }

        $pass = $radarPasses->queue(AiPassTrigger::Manual);
        $messageBus->dispatch(new RunAiPass(AiPassTrigger::Manual, $pass->getId()));
        $this->addFlash(
            'success',
            'Passage lancé : l\'IA classe et décrit les liens, puis remet les catégories en cohérence.',
        );

        return $this->redirectToRoute('app_admin_ai_pass_index');
    }
}
