<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Type\DescriptionOrigin;
use App\Enum\Type\LinkChannel;
use App\Enum\Type\LinkFamily;
use App\Enum\Type\PreviewStatus;
use App\Enum\Type\SkillOrigin;
use App\Enum\Type\SourceType;
use App\Repository\LinkRepository;
use App\Service\Preview\LinkPreview;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LinkRepository::class)]
#[ORM\Index(name: 'IDX_LINK_POSTED_AT', fields: ['postedAt'])]
#[ORM\Index(name: 'IDX_LINK_PREVIEW_FETCHED_AT', fields: ['previewFetchedAt'])]
#[ORM\Index(name: 'IDX_LINK_LIKE_COUNT', fields: ['likeCount'])]
#[ORM\UniqueConstraint(name: 'UNIQ_LINK_NORMALIZED_URL', fields: ['normalizedUrl'])]
class Link
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 2048)]
    private string $url;

    // Le défaut n'existe que parce que SQLite refuse ADD COLUMN NOT NULL sans défaut : la valeur est toujours posée au constructeur.
    #[ORM\Column(name: 'normalized_url', length: 2048, options: ['default' => ''])]
    private string $normalizedUrl;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $context;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'posted_by_id', nullable: false, onDelete: 'RESTRICT')]
    private User $postedBy;

    #[ORM\Column(name: 'posted_at')]
    private \DateTimeImmutable $postedAt;

    #[ORM\Column(name: 'source_type', length: 20, enumType: SourceType::class, options: ['default' => 'article'])]
    private SourceType $sourceType;

    #[ORM\Column(name: 'preview_status', length: 20, enumType: PreviewStatus::class, options: ['default' => 'pending'])]
    private PreviewStatus $previewStatus = PreviewStatus::Pending;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $title = null;

    #[ORM\Column(length: 500, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(name: 'description_origin', length: 20, nullable: true, enumType: DescriptionOrigin::class)]
    private ?DescriptionOrigin $descriptionOrigin = null;

    #[ORM\Column(name: 'image_url', length: 2048, nullable: true)]
    private ?string $imageUrl = null;

    #[ORM\Column(name: 'site_name', length: 255, nullable: true)]
    private ?string $siteName = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $author = null;

    #[ORM\Column(name: 'published_at', nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(name: 'image_path', length: 100, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(name: 'favicon_path', length: 100, nullable: true)]
    private ?string $faviconPath = null;

    #[ORM\Column(name: 'github_stars', nullable: true)]
    private ?int $githubStars = null;

    #[ORM\Column(name: 'github_language', length: 50, nullable: true)]
    private ?string $githubLanguage = null;

    #[ORM\Column(name: 'preview_fetched_at', nullable: true)]
    private ?\DateTimeImmutable $previewFetchedAt = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $seeded;

    #[ORM\Column(name: 'announced_at', nullable: true)]
    private ?\DateTimeImmutable $announcedAt = null;

    /** Premier classement fait par l'IA : porte le marqueur « IA » des catégories. */
    #[ORM\Column(name: 'ai_classified_at', nullable: true)]
    private ?\DateTimeImmutable $aiClassifiedAt = null;

    /** Dernier envoi à l'IA d'un passage de Radar : les liens jamais tentés passent avant ceux qu'elle a manqués. */
    #[ORM\Column(name: 'ai_attempted_at', nullable: true)]
    private ?\DateTimeImmutable $aiAttemptedAt = null;

    #[ORM\Column(name: 'is_skill', options: ['default' => false])]
    private bool $skill = false;

    /** `null` tant que personne n'a tranché : le lien attend l'examen de l'IA. */
    #[ORM\Column(name: 'skill_origin', length: 20, nullable: true, enumType: SkillOrigin::class)]
    private ?SkillOrigin $skillOrigin = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'source_id', nullable: true, onDelete: 'SET NULL')]
    private ?Source $source;

    /** `null` pour les liens antérieurs à son suivi, les reprises de l'historique et les articles de source. */
    #[ORM\Column(name: 'channel', length: 20, nullable: true, enumType: LinkChannel::class)]
    private ?LinkChannel $channel;

    /** Copie du nombre de lignes `LinkLike`, recalculée à chaque vote : le fil trie dessus sans agrégat paginé. */
    #[ORM\Column(name: 'like_count', options: ['default' => 0])]
    private int $likeCount = 0;

    /** @var Collection<int, Category> */
    #[ORM\ManyToMany(targetEntity: Category::class)]
    #[ORM\JoinTable(name: 'link_category')]
    #[ORM\OrderBy(['name' => 'ASC'])]
    private Collection $categories;

    /** @param iterable<Category> $categories */
    public function __construct(
        string $url,
        string $normalizedUrl,
        iterable $categories,
        User $postedBy,
        \DateTimeImmutable $postedAt,
        SourceType $sourceType,
        ?string $context = null,
        bool $seeded = false,
        ?Source $source = null,
        ?LinkChannel $channel = null,
    ) {
        $this->seeded = $seeded;
        $this->source = $source;
        $this->channel = $channel;
        $this->url = $url;
        $this->normalizedUrl = $normalizedUrl;
        $this->sourceType = $sourceType;
        $this->categories = new ArrayCollection();
        foreach ($categories as $category) {
            $this->categories->add($category);
        }
        $this->postedBy = $postedBy;
        $this->postedAt = $postedAt;
        $this->context = $context;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getNormalizedUrl(): string
    {
        return $this->normalizedUrl;
    }

    public function getContext(): ?string
    {
        return $this->context;
    }

    public function getPostedBy(): User
    {
        return $this->postedBy;
    }

    public function getPostedAt(): \DateTimeImmutable
    {
        return $this->postedAt;
    }

    /** @return Collection<int, Category> */
    public function getCategories(): Collection
    {
        return $this->categories;
    }

    /** Partagé depuis l'app iPhone et pas encore classé. */
    public function isUnclassified(): bool
    {
        return $this->categories->isEmpty();
    }

    public function addCategory(Category $category): void
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }
    }

    /** Retire `$absorbed` au profit de `$target`, sans doublon : une fusion n'ajoute jamais de catégorie au lien. */
    public function replaceCategory(Category $absorbed, Category $target): void
    {
        $this->categories->removeElement($absorbed);
        $this->addCategory($target);
    }

    public function getAiClassifiedAt(): ?\DateTimeImmutable
    {
        return $this->aiClassifiedAt;
    }

    public function getAiAttemptedAt(): ?\DateTimeImmutable
    {
        return $this->aiAttemptedAt;
    }

    public function markAiAttempted(\DateTimeImmutable $attemptedAt): void
    {
        $this->aiAttemptedAt = $attemptedAt;
    }

    public function markClassifiedByAi(\DateTimeImmutable $classifiedAt): void
    {
        $this->aiClassifiedAt = $classifiedAt;
    }

    /** L'IA ne fait que combler : une description déjà présente, d'où qu'elle vienne, n'est jamais remplacée. */
    public function describeByAi(string $description): void
    {
        if (null !== $this->description) {
            throw new \LogicException('Le lien a déjà une description : l\'IA ne la remplace pas.');
        }

        $this->description = $description;
        $this->descriptionOrigin = DescriptionOrigin::Ai;
    }

    /**
     * Reclassement par l'IA d'un lien déjà classé : ses catégories sont remplacées. Rien n'est annoncé, l'annonce
     * ne suit que le premier classement.
     *
     * @param non-empty-list<Category> $categories
     */
    public function reclassifyByAi(array $categories, \DateTimeImmutable $classifiedAt): void
    {
        if ($this->isUnclassified()) {
            throw new \LogicException('Un lien à classer se classe, il ne se reclasse pas.');
        }

        $this->categories->clear();
        foreach ($categories as $category) {
            $this->addCategory($category);
        }

        $this->aiClassifiedAt = $classifiedAt;
    }

    /** L'IA ne réécrit que ce qu'elle a écrit : une description venue de la page ou d'un membre reste intacte. */
    public function redescribeByAi(string $description): void
    {
        if (DescriptionOrigin::Ai !== $this->descriptionOrigin) {
            throw new \LogicException('La description ne vient pas de l\'IA : elle ne la réécrit pas.');
        }

        $this->description = $description;
    }

    /** Classé ou décrit par l'IA : le lien porte le marqueur « IA ». */
    public function isMarkedAi(): bool
    {
        return null !== $this->aiClassifiedAt || DescriptionOrigin::Ai === $this->descriptionOrigin;
    }

    public function isSeeded(): bool
    {
        return $this->seeded;
    }

    /** Source suivie qui a publié ce lien automatiquement, `null` pour un lien ajouté par un membre. */
    public function getSource(): ?Source
    {
        return $this->source;
    }

    public function isSkill(): bool
    {
        return $this->skill;
    }

    public function getSkillOrigin(): ?SkillOrigin
    {
        return $this->skillOrigin;
    }

    public function markSkill(bool $skill, SkillOrigin $origin): void
    {
        $this->skill = $skill;
        $this->skillOrigin = $origin;
    }

    /** @return non-empty-list<LinkFamily> */
    public function getFamilies(): array
    {
        $families = [];
        if (null !== $this->source) {
            $families[] = LinkFamily::Rss;
        }

        if ($this->skill) {
            $families[] = LinkFamily::Skill;
        }

        return [] === $families ? [LinkFamily::Other] : $families;
    }

    public function getChannel(): ?LinkChannel
    {
        return $this->channel;
    }

    public function getLikeCount(): int
    {
        return $this->likeCount;
    }

    public function recountLikes(int $likeCount): void
    {
        $this->likeCount = $likeCount;
    }

    public function getAnnouncedAt(): ?\DateTimeImmutable
    {
        return $this->announcedAt;
    }

    public function markAnnounced(\DateTimeImmutable $announcedAt): void
    {
        $this->announcedAt = $announcedAt;
    }

    public function getSourceType(): SourceType
    {
        return $this->sourceType;
    }

    public function getPreviewStatus(): PreviewStatus
    {
        return $this->previewStatus;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getDescriptionOrigin(): ?DescriptionOrigin
    {
        return $this->descriptionOrigin;
    }

    public function getImageUrl(): ?string
    {
        return $this->imageUrl;
    }

    public function getSiteName(): ?string
    {
        return $this->siteName;
    }

    public function getAuthor(): ?string
    {
        return $this->author;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function getFaviconPath(): ?string
    {
        return $this->faviconPath;
    }

    public function getGithubStars(): ?int
    {
        return $this->githubStars;
    }

    public function getGithubLanguage(): ?string
    {
        return $this->githubLanguage;
    }

    public function getPreviewFetchedAt(): ?\DateTimeImmutable
    {
        return $this->previewFetchedAt;
    }

    /** Aperçu actuellement enregistré (champs vides tant qu'aucun aperçu n'a abouti). */
    public function previewSnapshot(): LinkPreview
    {
        return new LinkPreview(
            $this->title,
            $this->description,
            $this->imageUrl,
            $this->siteName,
            $this->author,
            $this->publishedAt,
            null,
            $this->githubStars,
            $this->githubLanguage,
        );
    }

    /** `$imagePath` et `$faviconPath` désignent les visuels conservés par Radar ; `imageUrl` reste l'image d'origine. */
    public function applyPreview(
        LinkPreview $preview,
        ?string $imagePath,
        ?string $faviconPath,
        \DateTimeImmutable $fetchedAt,
    ): void {
        $this->title = $preview->title;
        // Une description de l'IA survit à la relance de l'aperçu, même si la page en fournit une.
        if (DescriptionOrigin::Ai !== $this->descriptionOrigin) {
            $this->description = $preview->description;
            $this->descriptionOrigin = null === $preview->description ? null : DescriptionOrigin::Page;
        }
        $this->imageUrl = $preview->imageUrl;
        $this->siteName = $preview->siteName;
        $this->author = $preview->author;
        $this->publishedAt = $preview->publishedAt;
        $this->githubStars = $preview->githubStars;
        $this->githubLanguage = $preview->githubLanguage;
        $this->imagePath = $imagePath;
        $this->faviconPath = $faviconPath;
        $this->previewStatus = PreviewStatus::Ready;
        $this->previewFetchedAt = $fetchedAt;
    }

    /** Un échec conserve le dernier aperçu connu : seule la date de la tentative change. */
    public function markPreviewUnavailable(\DateTimeImmutable $fetchedAt): void
    {
        if (PreviewStatus::Ready !== $this->previewStatus) {
            $this->previewStatus = PreviewStatus::Unavailable;
        }

        $this->previewFetchedAt = $fetchedAt;
    }
}
