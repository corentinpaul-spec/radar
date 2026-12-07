<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AnnouncementChannel;
use App\Exception\ChannelInUseException;
use App\Exception\ChannelTestFailedException;
use App\Exception\DefaultChannelRemovalException;
use App\Exception\DuplicateChannelNameException;
use App\Exception\InvalidWebhookUrlException;
use App\Form\AnnouncementChannelType;
use App\Form\AnnouncementRoutingType;
use App\Form\Model\AnnouncementChannelSubmission;
use App\Form\WeeklyTopType;
use App\Repository\AnnouncementChannelRepository;
use App\Security\AdminVoter;
use App\Service\AnnouncementChannelManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(AdminVoter::ADMIN)]
#[Route(path: '/channels')]
final class AdminAnnouncementChannelController extends AbstractController
{
    public function __construct(
        private readonly AnnouncementChannelManager $manager,
    ) {}

    #[Route(path: '', name: 'app_admin_channel_index', methods: ['GET', 'POST'])]
    public function index(Request $request, AnnouncementChannelRepository $channelRepository): Response
    {
        $default = $this->manager->defaultChannel();
        $submission = new AnnouncementChannelSubmission();
        $form = $this->createForm(AnnouncementChannelType::class, $submission);
        $form->handleRequest($request);

        if (
            $form->isSubmitted()
            && $form->isValid()
            && $this->saved($form, fn(): AnnouncementChannel => $this->manager->create($submission))
        ) {
            $this->addFlash('success', sprintf(
                null === $default ? 'Channel « %s » déclaré comme channel par défaut.' : 'Channel « %s » ajouté.',
                (string) $submission->name,
            ));

            return $this->redirectToRoute('app_admin_channel_index');
        }

        return $this->render('admin_announcement_channel/index.html.twig', [
            'form' => $form,
            'defaultChannel' => $default,
            'routingForm' => null === $default ? null : $this->routingForm($default),
            'weeklyTopForm' => $this->createForm(WeeklyTopType::class),
            'channels' => $channelRepository->findAllOrderedByName(),
        ]);
    }

    #[Route(path: '/routage', name: 'app_admin_channel_routing', methods: ['POST'])]
    public function routing(Request $request): Response
    {
        $default = $this->manager->defaultChannel();
        if (null === $default) {
            $this->addFlash('error', 'Déclarez d\'abord le channel par défaut.');

            return $this->redirectToRoute('app_admin_channel_index');
        }

        $form = $this->routingForm($default);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash('error', 'Routage non enregistré : rechargez la page et recommencez.');

            return $this->redirectToRoute('app_admin_channel_index');
        }

        /** @var array<string, ?AnnouncementChannel> $routing */
        $routing = $form->getData();
        $this->manager->route($routing);
        $this->addFlash('success', 'Routage des annonces enregistré.');

        return $this->redirectToRoute('app_admin_channel_index');
    }

    #[Route(
        path: '/{id}/modifier',
        name: 'app_admin_channel_edit',
        requirements: ['id' => '\d+'],
        methods: ['GET', 'POST'],
    )]
    public function edit(Request $request, AnnouncementChannel $channel): Response
    {
        $submission = new AnnouncementChannelSubmission();
        $submission->name = $channel->getName();
        $form = $this->createForm(AnnouncementChannelType::class, $submission, ['creation' => false]);
        $form->handleRequest($request);

        if (
            $form->isSubmitted()
            && $form->isValid()
            && $this->saved($form, function () use ($channel, $submission): void {
                $this->manager->update($channel, $submission);
            })
        ) {
            $this->addFlash('success', sprintf('Channel « %s » enregistré.', $channel->getName()));

            return $this->redirectToRoute('app_admin_channel_index');
        }

        return $this->render('admin_announcement_channel/edit.html.twig', ['form' => $form, 'channel' => $channel]);
    }

    #[Route(path: '/{id}/tester', name: 'app_admin_channel_test', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('channel-test')]
    public function test(AnnouncementChannel $channel): Response
    {
        try {
            $this->manager->test($channel);
            $this->addFlash('success', sprintf('Message de test envoyé dans « %s ».', $channel->getName()));
        } catch (ChannelTestFailedException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_channel_index');
    }

    #[Route(
        path: '/{id}/supprimer',
        name: 'app_admin_channel_remove',
        requirements: ['id' => '\d+'],
        methods: ['POST'],
    )]
    #[IsCsrfTokenValid('channel-remove')]
    public function remove(AnnouncementChannel $channel): Response
    {
        try {
            $this->manager->remove($channel);
            $this->addFlash('success', sprintf('Channel « %s » supprimé.', $channel->getName()));
        } catch (DefaultChannelRemovalException|ChannelInUseException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_admin_channel_index');
    }

    private function routingForm(AnnouncementChannel $default): FormInterface
    {
        return $this->createForm(AnnouncementRoutingType::class, $this->manager->routing(), [
            'action' => $this->generateUrl('app_admin_channel_routing'),
            'default_channel' => $default->getName(),
        ]);
    }

    /** @param \Closure(): mixed $save */
    private function saved(FormInterface $form, \Closure $save): bool
    {
        try {
            $save();

            return true;
        } catch (DuplicateChannelNameException $exception) {
            $form->get('name')->addError(new FormError($exception->getMessage()));
        } catch (InvalidWebhookUrlException $exception) {
            $form->get('webhookUrl')->addError(new FormError($exception->getMessage()));
        }

        return false;
    }
}
