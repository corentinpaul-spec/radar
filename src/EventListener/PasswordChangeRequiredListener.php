<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Mot de passe provisoire (choisi par un admin à la création ou à la réinitialisation) : tant que le membre ne l'a pas
 * remplacé, toute page le renvoie vers « Mon mot de passe ». L'API et le MCP, sans session, ne sont pas concernés.
 */
final readonly class PasswordChangeRequiredListener
{
    private const array ALLOWED_ROUTES = ['app_account_password', 'app_csp_report'];

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    /**
     * Après le routage (32) et le pare-feu (8). Sans cookie de session, rien à lire : lire l'utilisateur démarrerait une
     * session, ce qui rendrait privées les réponses publiques (bandeaux des annonces).
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
    public function redirectToPasswordPage(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (
            !$event->isMainRequest()
            || !$request->hasPreviousSession()
            || in_array($request->attributes->getString('_route'), self::ALLOWED_ROUTES, strict: true)
        ) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User || !$user->isPasswordChangeRequired()) {
            return;
        }

        $event->setResponse(new RedirectResponse($this->urlGenerator->generate('app_account_password')));
    }
}
