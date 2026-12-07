<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\AnnouncementChannel;
use App\Form\WeeklyTopType;
use App\Security\AdminVoter;
use App\Service\AnnouncementChannelManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Réglage du top hebdo, affiché dans l'onglet Channels. */
#[IsGranted(AdminVoter::ADMIN)]
final class AdminWeeklyTopController extends AbstractController
{
    /** Sans channel par défaut, pas de top : le formulaire n'est pas affiché, une requête forgée est refusée. */
    #[Route(path: '/channels/top-hebdo', name: 'app_admin_channel_weekly_top', methods: ['POST'])]
    public function save(Request $request, AnnouncementChannelManager $manager): Response
    {
        $form = $this->createForm(WeeklyTopType::class);
        $form->handleRequest($request);

        if (null === $manager->defaultChannel() || !$form->isSubmitted() || !$form->isValid()) {
            $this->addFlash(
                'error',
                'Top hebdo non enregistré : déclarez le channel par défaut, rechargez la page et recommencez.',
            );

            return $this->redirectToRoute('app_admin_channel_index');
        }

        /** @var ?AnnouncementChannel $channel */
        $channel = $form->get('channel')->getData();
        $manager->setWeeklyTop($channel);
        $this->addFlash(
            'success',
            null === $channel
                ? 'Top hebdo désactivé.'
                : sprintf('Top hebdo envoyé chaque lundi à 10 h dans « %s ».', $channel->getName()),
        );

        return $this->redirectToRoute('app_admin_channel_index');
    }
}
