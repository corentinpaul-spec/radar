<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Form\AccountPasswordType;
use App\Form\Model\AccountPassword;
use App\Service\UserManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class AccountController extends AbstractController
{
    /**
     * Le nouveau mot de passe fait tomber les autres sessions et les cookies « Se souvenir de moi » (signés sur le
     * mot de passe) ; la session en cours est rouverte aussitôt.
     */
    #[Route(path: '/mon-compte/mot-de-passe', name: 'app_account_password', methods: ['GET', 'POST'])]
    public function password(
        Request $request,
        UserManager $userManager,
        Security $security,
        #[CurrentUser]
        User $user,
    ): Response {
        $submission = new AccountPassword();
        $form = $this->createForm(AccountPasswordType::class, $submission);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userManager->changeOwnPassword($user, (string) $submission->newPassword);
            $security->login($user, 'form_login', 'main');
            $this->addFlash('success', 'Mot de passe changé. Une clé d\'extension éventuelle est à régénérer.');

            return $this->redirectToRoute('app_page');
        }

        return $this->render('account/password.html.twig', [
            'form' => $form,
            'required' => $user->isPasswordChangeRequired(),
        ]);
    }
}
