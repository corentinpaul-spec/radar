<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AiPass;
use App\Entity\Category;
use App\Entity\Link;
use App\Enum\Type\AiPassTrigger;
use App\Enum\Type\SkillOrigin;
use App\Enum\Type\SourceType;
use App\Repository\LinkRepository;
use App\Repository\UserRepository;
use App\Service\AiPassJournal;
use App\Service\Preview\LinkPreview;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Passages de l'IA sur la base de test partagée. Les liens créés ici sont datés dans le futur : un passage, qui prend
 * les plus récents d'abord, les traite avant ceux des autres tests. Aucun passage n'est laissé ouvert.
 */
abstract class AiTestCase extends KernelTestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();
        self::bootKernel();
        $this->cleanUp();
    }

    #[\Override]
    protected function tearDown(): void
    {
        $this->cleanUp();
        parent::tearDown();
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    protected function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }

    /**
     * @param list<Category> $categories
     * @param array{title?: string, description?: string, pending?: bool, seeded?: bool, postedAt?: string, context?: string, url?: string, skill?: bool, skillOrigin?: SkillOrigin} $state
     */
    protected function link(array $categories = [], array $state = []): Link
    {
        $url = $state['url'] ?? sprintf('https://example.com/ia/%s', uniqid());
        $link = new Link(
            $url,
            $url,
            $categories,
            $this->service(UserRepository::class)->findOneByEmail('marie@example.com') ?? self::fail('Compte absent.'),
            new \DateTimeImmutable($state['postedAt'] ?? '+50 years'),
            SourceType::Article,
            $state['context'] ?? null,
            seeded: $state['seeded'] ?? false,
        );
        if (!($state['pending'] ?? false)) {
            $link->applyPreview(
                new LinkPreview(
                    title: $state['title'] ?? 'Lien ' . uniqid(),
                    description: $state['description'] ?? null,
                ),
                null,
                null,
                new \DateTimeImmutable(),
            );
        }

        $skillOrigin = $state['skillOrigin'] ?? null;
        if (null !== $skillOrigin) {
            $link->markSkill($state['skill'] ?? false, $skillOrigin);
        }

        $this->entityManager()->persist($link);
        $this->entityManager()->flush();

        return $link;
    }

    protected function category(?string $name = null): Category
    {
        $category = new Category($name ?? 'Catégorie ' . uniqid(), new \DateTimeImmutable());
        $this->entityManager()->persist($category);
        $this->entityManager()->flush();

        return $category;
    }

    protected function pass(AiPassTrigger $trigger = AiPassTrigger::Manual): AiPass
    {
        return $this->service(AiPassJournal::class)->start($trigger);
    }

    protected function entityManager(): EntityManagerInterface
    {
        return $this->service(EntityManagerInterface::class);
    }

    /** Relit une entité depuis la base, hors de l'unité de travail. */
    protected function reload(Link $link): Link
    {
        $this->entityManager()->clear();

        return $this->entityManager()->find(Link::class, $link->getId()) ?? self::fail('Lien disparu.');
    }

    /** @return list<string> types des entrées du journal, dans l'ordre */
    protected static function entryTypes(AiPass $pass): array
    {
        return array_column($pass->getEntries(), 'type');
    }

    /**
     * Le journal repart vide : un passage ouvert bloquerait les suivants, et le plafond de fusions se compte sur 24 h
     * tous passages confondus. Les liens datés dans le futur ne viennent que de ces tests : ceux d'un test
     * précédent fausseraient l'ordre « les plus récents d'abord ».
     */
    private function cleanUp(): void
    {
        $this
            ->entityManager()
            ->createQuery('DELETE FROM ' . AiPass::class . ' p')
            ->execute();

        /** @var list<Link> $links */
        $links = $this
            ->entityManager()
            ->createQuery('SELECT l FROM ' . Link::class . ' l WHERE l.postedAt > :future')
            ->setParameter('future', new \DateTimeImmutable('+10 years'))
            ->getResult();
        foreach ($links as $link) {
            $this->service(LinkRepository::class)->remove($link);
        }
    }
}
