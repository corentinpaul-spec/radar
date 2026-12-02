<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Entity\Source;
use App\Entity\User;
use App\Enum\Type\LinkChannel;
use App\Enum\Type\PreviewStatus;
use App\Exception\CategoryLimitException;
use App\Exception\DuplicateLinkException;
use App\Exception\LinkNotReadyException;
use App\Exception\LinkUnclassifiedException;
use App\Exception\NoAnnouncementChannelException;
use App\Form\Model\HistoricalLinkSubmission;
use App\Form\Model\LinkSubmission;
use App\Message\FetchLinkPreview;
use App\Repository\LinkRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Messenger\MessageBusInterface;

final readonly class LinkManager
{
    public function __construct(
        private LinkRepository $linkRepository,
        private LinkUrlAnalyzer $urlAnalyzer,
        private ClockInterface $clock,
        private MessageBusInterface $messageBus,
        private LinkAnnouncer $announcer,
    ) {}

    /** @throws DuplicateLinkException quand le lien existe déjà : rien n'est créé */
    public function add(LinkSubmission $submission, User $poster): Link
    {
        return $this->create($submission, $poster, $this->clock->now(), seeded: false);
    }

    /**
     * Reprise d'un lien de l'historique Chat : date et posteur d'origine, jamais annoncé (R5).
     *
     * @throws DuplicateLinkException quand le lien existe déjà : rien n'est créé
     */
    public function seed(HistoricalLinkSubmission $submission): Link
    {
        if (null === $submission->poster || null === $submission->postedAt) {
            throw new \LogicException('Une reprise validée porte toujours son posteur et sa date d\'origine.');
        }

        return $this->create($submission, $submission->poster, $submission->postedAt, seeded: true);
    }

    /**
     * Article d'une source suivie : classé dans les catégories de la source, daté de la relève, sans contexte.
     *
     * @throws DuplicateLinkException quand le lien existe déjà : rien n'est créé
     */
    public function publish(Source $source, string $url, User $poster): Link
    {
        $submission = new LinkSubmission();
        $submission->url = $url;
        $submission->categories = array_values($source->getCategories()->toArray());
        $submission->channel = null;

        return $this->create($submission, $poster, $this->clock->now(), seeded: false, source: $source);
    }

    /**
     * Lien partagé en un geste depuis l'app iPhone : sans catégorie, « à classer » par n'importe quel membre.
     *
     * @throws DuplicateLinkException quand le lien existe déjà : rien n'est créé
     */
    public function collect(string $url, User $poster): Link
    {
        $submission = new LinkSubmission();
        $submission->url = $url;
        $submission->channel = LinkChannel::Ios;

        return $this->create($submission, $poster, $this->clock->now(), seeded: false);
    }

    /**
     * Ajoute à un lien existant les catégories qu'il n'a pas encore, sans annonce (R5), sauf s'il était à classer.
     * À appeler par `LinkClassifier`, qui relit le lien sous son verrou.
     *
     * @param iterable<Category> $categories
     *
     * @throws CategoryLimitException quand le lien dépasserait trois catégories : rien n'est modifié
     */
    public function complete(Link $link, iterable $categories): void
    {
        $missing = [];
        foreach ($categories as $category) {
            if ($link->getCategories()->contains($category) || in_array($category, $missing, strict: true)) {
                continue;
            }

            $missing[] = $category;
        }

        if (($link->getCategories()->count() + count($missing)) > LinkSubmission::MAX_CATEGORIES) {
            throw new CategoryLimitException();
        }

        $firstClassification = $link->isUnclassified() && [] !== $missing;
        foreach ($missing as $category) {
            $link->addCategory($category);
        }

        // Aperçu en attente : le handler d'aperçu annoncera, le lien ayant désormais des catégories.
        if ($firstClassification && PreviewStatus::Pending !== $link->getPreviewStatus()) {
            $this->announcer->announce($link);
        }

        $this->linkRepository->save($link);
    }

    public function remove(Link $link): void
    {
        $this->announcer->forget($link);
        $this->linkRepository->remove($link);
    }

    /**
     * Annonce à nouveau un lien, déjà annoncé ou non, repris compris.
     *
     * @throws LinkNotReadyException tant que l'aperçu est attendu : l'annonce automatique partirait aussi
     * @throws LinkUnclassifiedException tant qu'il est à classer : il sera annoncé à son premier classement
     * @throws NoAnnouncementChannelException quand le routage ne mène à aucun channel
     */
    public function reannounce(Link $link): void
    {
        if (PreviewStatus::Pending === $link->getPreviewStatus()) {
            throw new LinkNotReadyException();
        }

        if ($link->isUnclassified()) {
            throw new LinkUnclassifiedException();
        }

        $this->announcer->reannounce($link);
        $this->linkRepository->save($link);
    }

    /** Lien déjà présent sous cette adresse, une fois normalisée (www, slash final, paramètres de suivi…). */
    public function findDuplicate(string $url): ?Link
    {
        return $this->linkRepository->findOneByNormalizedUrl($this->urlAnalyzer->normalize($url));
    }

    private function create(
        LinkSubmission $submission,
        User $poster,
        \DateTimeImmutable $postedAt,
        bool $seeded,
        ?Source $source = null,
    ): Link {
        $url = (string) $submission->url;
        $existing = $this->findDuplicate($url);
        if (null !== $existing) {
            throw new DuplicateLinkException($existing);
        }

        $context = trim($submission->context ?? '');
        $link = new Link(
            $url,
            $this->urlAnalyzer->normalize($url),
            $submission->categories,
            $poster,
            $postedAt,
            $this->urlAnalyzer->sourceType($url),
            '' === $context ? null : $context,
            $seeded,
            $source,
            $submission->channel,
        );

        $this->linkRepository->save($link);
        $this->messageBus->dispatch(new FetchLinkPreview((int) $link->getId()));

        return $link;
    }
}
