<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\CategoryRepository;
use App\Repository\LinkRepository;
use App\Search\FeedQuery;
use App\Security\AdminVoter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class PageController extends AbstractController
{
    public function __construct(
        private readonly LinkRepository $linkRepository,
        private readonly CategoryRepository $categoryRepository,
    ) {}

    #[Route(path: '/', name: 'app_page')]
    public function index(#[MapQueryString] FeedQuery $query = new FeedQuery()): Response
    {
        $categories = $this->categoryRepository->findByIdsOrderedByName($query->categories);
        if (\count($categories) !== \count(array_unique($query->categories))) {
            throw $this->createNotFoundException();
        }

        $links = $this->linkRepository->findFiltered($query->filter($categories), $query->page);
        if ($links->getPageNumber() > 1 && 0 === $links->count()) {
            throw $this->createNotFoundException();
        }

        return $this->render('page/index.html.twig', [
            'links' => $links,
            'q' => $query->q,
            'page' => $query->page,
            'teams' => $query->team,
            'categories' => $categories,
            'types' => $query->type,
            'unclassified' => $query->unclassified,
            'families' => $query->family,
            'sort' => $query->sort,
        ]);
    }

    #[Route(path: '/design-system', name: 'app_design_system')]
    #[IsGranted(AdminVoter::PERMANENT_ADMIN)]
    public function designSystem(): Response
    {
        return $this->render('page/design-system.html.twig');
    }

    /**
     * @throws TransportExceptionInterface
     */
    #[Route(path: '/test-email', name: 'app_test_email', env: 'dev')]
    public function testEmail(MailerInterface $mailer): Response
    {
        $email = new Email()
            ->from('hello@example.com')
            ->to('test@example.com')
            ->subject('Test Email from Symfony')
            ->text('This is a test email sent from Symfony and Mailpit.')
            ->html('<p>This is a test email sent from <b>Symfony</b> and <b>Mailpit</b>.</p>');

        $mailer->send($email);

        $this->addFlash('success', 'Email de test envoyé avec succès !');

        return $this->redirectToRoute('app_login');
    }
}
