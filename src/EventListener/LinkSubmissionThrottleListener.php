<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;

/**
 * Création de liens plafonnée par membre (`limiter.link_submission`), formulaire, extension et iPhone confondus : une
 * clé volée ne peut pas inonder Radar ni Google Chat. Toute soumission compte, même refusée ensuite. Les articles des
 * sources (plafonnés par relève) et la reprise de l'historique n'y sont pas soumis.
 */
final readonly class LinkSubmissionThrottleListener
{
    private const array PATHS = ['/liens/ajouter', '/api/extension/links', '/api/extension/shared-links'];
    private const string MESSAGE = 'Trop de liens ajoutés en une heure : réessayez un peu plus tard.';

    public function __construct(
        #[Autowire(service: 'limiter.link_submission')]
        private RateLimiterFactoryInterface $limiterFactory,
        private Security $security,
    ) {}

    /**
     * Après le pare-feu (priorité 8) : le membre est connu. Il n'est lu que sur les routes visées : lire l'utilisateur
     * démarre la session, ce qui rendrait privées les réponses publiques (bandeaux des annonces).
     */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 4)]
    public function rejectBeyondHourlyLimit(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if (!$request->isMethod('POST') || !in_array($request->getPathInfo(), self::PATHS, strict: true)) {
            return;
        }

        $user = $this->security->getUser();
        if (null === $user) {
            return;
        }

        if ($this->limiterFactory->create($user->getUserIdentifier())->consume()->isAccepted()) {
            return;
        }

        $event->setResponse(
            str_starts_with($request->getPathInfo(), '/api/')
                ? new JsonResponse(['detail' => self::MESSAGE], Response::HTTP_TOO_MANY_REQUESTS)
                : new Response(self::MESSAGE, Response::HTTP_TOO_MANY_REQUESTS, [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                ]),
        );
    }
}
