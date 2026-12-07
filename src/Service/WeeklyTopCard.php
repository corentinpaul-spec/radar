<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Category;
use App\Entity\Link;
use App\Twig\LinkExtension;
use Symfony\Component\Notifier\Bridge\GoogleChat\GoogleChatOptions;
use Symfony\Component\Notifier\Message\ChatMessage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Carte Google Chat du top hebdo : rang, titre, nombre de « j'aime », catégories et lien vers Radar. Aucun nom : les
 * votes sont anonymes. Titres et catégories viennent de l'extérieur, et Chat interprète le HTML : mêmes protections que
 * `LinkAnnouncementCard`.
 */
final readonly class WeeklyTopCard
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
        private LinkExtension $linkExtension,
    ) {}

    /** @param list<Link> $links dans l'ordre du top */
    public function message(WeeklyTopWindow $week, array $links): ChatMessage
    {
        $period = sprintf('du %s au %s', $week->start->format('d/m'), $week->end->modify('-1 day')->format('d/m'));
        // Le transport envoie les options seules : le sujet ne sert qu'aux tests et aux logs.
        $fallbackText = sprintf('Top hebdo Radar %s', $period);
        $options = new GoogleChatOptions(['fallbackText' => $fallbackText]);

        return new ChatMessage($fallbackText, $options->cardV2([
            'cardId' => sprintf('weekly-top-%s', $week->start->format('Y-m-d')),
            'card' => [
                'header' => ['title' => 'Top hebdo', 'subtitle' => sprintf('Les liens les plus aimés %s', $period)],
                'sections' => [['widgets' => array_map($this->widget(...), $links, array_keys($links))]],
            ],
        ]));
    }

    /** @return array<string, mixed> */
    private function widget(Link $link, int $index): array
    {
        $categories = implode(
            ', ',
            $link
                ->getCategories()
                ->map(fn(Category $category): string => $this->safeText($category->getName()))
                ->toArray(),
        );
        $text = [
            'topLabel' => sprintf('#%d · %d j\'aime', $index + 1, $link->getLikeCount()),
            'text' => sprintf('<b>%s</b>', $this->safeText($this->linkExtension->title($link))),
            'wrapText' => true,
            'button' => [
                'text' => 'Voir dans Radar',
                'onClick' => ['openLink' => ['url' => $this->urlGenerator->generate(
                    'app_link_show',
                    ['id' => $link->getId()],
                    UrlGeneratorInterface::ABSOLUTE_URL,
                )]],
            ],
        ];
        if ('' !== $categories) {
            $text['bottomLabel'] = $categories;
        }

        return ['decoratedText' => $text];
    }

    /** `<users/all>` notifierait tout l'espace, `<a href=…>` déguiserait un lien. */
    private function safeText(string $text): string
    {
        return strtr($text, ['<' => '‹', '>' => '›']);
    }
}
