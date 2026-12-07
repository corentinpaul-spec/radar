<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Link;
use App\Entity\User;
use App\Exception\OwnLinkLikeException;
use App\Service\LinkLiker;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** « J'aime » d'une carte : le formulaire envoie l'état voulu, une double soumission est sans effet. */
final class LinkLikeController extends AbstractController
{
    #[Route(path: '/liens/{id}/jaime', name: 'app_link_like', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('link-like')]
    public function like(Link $link, Request $request, LinkLiker $liker, #[CurrentUser] User $user): Response
    {
        $liked = $request->request->getBoolean('liked');
        try {
            ($liked ? $liker->like(...) : $liker->unlike(...))($link, $user);
        } catch (OwnLinkLikeException $exception) {
            throw $this->createAccessDeniedException($exception->getMessage(), $exception);
        }

        if ($request->headers->has('Turbo-Frame')) {
            return $this->render('link/_like.html.twig', [
                'link' => $link,
                'liked' => $liked,
            ]);
        }

        // Hors Turbo Frame (JavaScript absent), retour à la page d'où il a voté, jamais vers un autre site.
        $referer = (string) $request->headers->get('referer');
        $sameSite = str_starts_with($referer, $request->getSchemeAndHttpHost() . '/');

        return $this->redirect($sameSite ? $referer : $this->generateUrl('app_page'), Response::HTTP_SEE_OTHER);
    }
}
