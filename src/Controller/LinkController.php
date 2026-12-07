<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Link;
use App\Entity\User;
use App\Enum\Type\LinkChannel;
use App\Exception\DuplicateLinkException;
use App\Exception\LinkAlreadyClassifiedException;
use App\Form\HistoricalLinkType;
use App\Form\LinkClassificationType;
use App\Form\LinkType;
use App\Form\Model\HistoricalLinkSubmission;
use App\Form\Model\LinkClassification;
use App\Form\Model\LinkSubmission;
use App\Repository\LinkLikeRepository;
use App\Security\AdminVoter;
use App\Service\LinkClassifier;
use App\Service\LinkManager;
use App\Service\LinkOpeningRecorder;
use App\Service\LinkSkillMarker;
use App\Service\SharedLinkExtractor;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class LinkController extends AbstractController
{
    #[Route(path: '/liens/ajouter', name: 'app_link_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        LinkManager $linkManager,
        SharedLinkExtractor $sharedLinkExtractor,
        #[CurrentUser]
        User $user,
    ): Response {
        $submission = new LinkSubmission();
        // Le menu Partager du téléphone ouvre cette page en GET avec `url`, `text` et `title` (manifeste, share_target).
        $shared =
            $request->isMethod('GET') && [] !== array_intersect(['url', 'text', 'title'], $request->query->keys());
        if ($shared) {
            $submission->url = $sharedLinkExtractor->extract(
                $request->query->getString('url'),
                $request->query->getString('text'),
                $request->query->getString('title'),
            );
            $submission->channel = LinkChannel::Share;
        }

        $form = $this->createForm(LinkType::class, $submission);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $linkManager->add($submission, $user);
                $this->addFlash('success', 'Lien ajouté.');

                return $this->redirectToRoute('app_page');
            } catch (DuplicateLinkException $exception) {
                // La carte existante est affichée par le composant LinkForm.
                $form->get('url')->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('link/new.html.twig', [
            'form' => $form,
            'share_without_link' => $shared && null === $submission->url,
        ]);
    }

    /** Lien daté et attribué à un autre membre : réservé à l'admin permanent, qui reprend l'historique Chat. */
    #[Route(path: '/liens/reprendre', name: 'app_link_seed', methods: ['GET', 'POST'])]
    #[IsGranted(AdminVoter::PERMANENT_ADMIN)]
    public function seed(Request $request, LinkManager $linkManager, #[CurrentUser] User $user): Response
    {
        $submission = new HistoricalLinkSubmission();
        $submission->poster = $user;
        $form = $this->createForm(HistoricalLinkType::class, $submission);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $linkManager->seed($submission);
                $this->addFlash('success', 'Lien repris de Chat.');

                return $this->redirectToRoute('app_page');
            } catch (DuplicateLinkException $exception) {
                // La carte existante est affichée par le composant LinkForm.
                $form->get('url')->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('link/seed.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route(
        path: '/liens/{id}/classer',
        name: 'app_link_classify',
        requirements: ['id' => '\d+'],
        methods: [
            'GET',
            'POST',
        ],
    )]
    public function classify(Link $link, Request $request, LinkClassifier $linkClassifier): Response
    {
        if (!$link->isUnclassified()) {
            $this->addFlash('success', 'Ce lien est déjà classé.');

            return $this->redirectToRoute('app_page');
        }

        $classification = new LinkClassification();
        $form = $this->createForm(LinkClassificationType::class, $classification);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $linkClassifier->classify($link, $classification->categories);
                $this->addFlash('success', 'Lien classé.');
            } catch (LinkAlreadyClassifiedException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }

            return $this->redirectToRoute('app_page');
        }

        return $this->render('link/classify.html.twig', [
            'form' => $form,
            'link' => $link,
        ]);
    }

    #[Route(path: '/liens/{id}', name: 'app_link_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Link $link, LinkLikeRepository $likeRepository, #[CurrentUser] User $user): Response
    {
        return $this->render('link/show.html.twig', [
            'link' => $link,
            'liked' => [] !== $likeRepository->findLikedLinkIds($user, [(int) $link->getId()]),
        ]);
    }

    #[Route(path: '/liens/{id}/ouvrir', name: 'app_link_open', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function open(Link $link, LinkOpeningRecorder $recorder, #[CurrentUser] User $user): Response
    {
        $recorder->record($link, $user);

        return $this->redirect($link->getUrl());
    }

    /** Une vidéo lancée dans sa carte est une ouverture du lien, comptée comme un clic sur « Ouvrir ». */
    #[Route(path: '/liens/{id}/lecture', name: 'app_link_play', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('link-play')]
    public function play(Link $link, LinkOpeningRecorder $recorder, #[CurrentUser] User $user): Response
    {
        $recorder->record($link, $user);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /**
     * Un membre tranche si le lien est une skill : le formulaire envoie l'état voulu, une double soumission est sans
     * effet. Retour à la page d'origine pour garder ses filtres, jamais vers un autre site.
     */
    #[Route(path: '/liens/{id}/skill', name: 'app_link_skill', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('link-skill')]
    public function markSkill(Link $link, Request $request, LinkSkillMarker $marker): Response
    {
        $marker->markByMember($link, $request->request->getBoolean('skill'));

        return $this->backToReferer($request);
    }

    private function backToReferer(Request $request): Response
    {
        $referer = (string) $request->headers->get('referer');
        $sameSite = str_starts_with($referer, $request->getSchemeAndHttpHost() . '/');

        return $this->redirect($sameSite ? $referer : $this->generateUrl('app_page'), Response::HTTP_SEE_OTHER);
    }
}
