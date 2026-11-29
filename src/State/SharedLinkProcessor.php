<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use ApiPlatform\Validator\Exception\ValidationException;
use App\ApiResource\SharedLink;
use App\Entity\User;
use App\Form\Model\LinkSubmission;
use App\Service\LinkManager;
use App\Service\SharedLinkExtractor;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** @implements ProcessorInterface<SharedLink, SharedLink> */
final readonly class SharedLinkProcessor implements ProcessorInterface
{
    public function __construct(
        private LinkManager $linkManager,
        private SharedLinkExtractor $extractor,
        private ValidatorInterface $validator,
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
    ) {}

    #[\Override]
    public function process(
        mixed $data,
        Operation $operation,
        array $uriVariables = [],
        array $context = [],
    ): SharedLink {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new \LogicException('Le pare-feu de l\'API authentifie toujours un membre.');
        }

        $url = $this->extractor->extract($data->url, $data->text, title: null);
        if (null === $url) {
            throw new ValidationException(new ConstraintViolationList([
                new ConstraintViolation('Aucun lien trouvé dans le partage.', null, [], $data, 'url', $data->url),
            ]));
        }

        // Mêmes règles d'adresse que le formulaire d'ajout ; seules les catégories sont différées.
        $submission = new LinkSubmission();
        $submission->url = $url;
        $violations = $this->validator->validateProperty($submission, 'url');
        if (count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $link = $this->linkManager->collect($url, $user);

        return new SharedLink(
            id: $link->getId(),
            url: $link->getUrl(),
            cardUrl: $this->urlGenerator->generate(
                'app_link_show',
                ['id' => $link->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL,
            ),
        );
    }
}
