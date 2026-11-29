<?php

declare(strict_types=1);

namespace App\Search;

use App\Enum\Type\AdminLinkSort;
use App\Enum\Type\DescriptionOrigin;
use App\Enum\Type\LinkOrigin;
use App\Enum\Type\SourceType;
use App\Exception\InvalidFilterException;
use Symfony\Component\HttpFoundation\InputBag;

/**
 * Filtres cumulés (ET) et tri de la liste d'administration des liens. Un filtre à `null` ne filtre pas.
 * Lu depuis la requête plutôt que mappé : les listes « Tous » du formulaire envoient des valeurs vides.
 */
final class AdminLinkFilter
{
    public string $q = '';
    public ?bool $announced = null;
    public ?bool $classified = null;
    public ?bool $described = null;
    public ?DescriptionOrigin $descriptionOrigin = null;
    public ?LinkOrigin $origin = null;
    public bool $previewFailed = false;
    public ?SourceType $sourceType = null;
    public AdminLinkSort $sort = AdminLinkSort::Added;
    public bool $ascending = false;

    /**
     * @template T of bool|float|int|null|string
     *
     * @param InputBag<T> $parameters
     *
     * @throws InvalidFilterException quand une valeur n'est pas reconnue
     */
    public static function fromQuery(InputBag $parameters): self
    {
        $descriptionOrigin = $parameters->getString('provenance');
        $origin = $parameters->getString('origine');
        $sourceType = $parameters->getString('type');
        $sort = $parameters->getString('tri');

        $filter = new self();
        $filter->q = $parameters->getString('q');
        $filter->announced = self::yesNo($parameters->getString('annonce'));
        $filter->classified = self::yesNo($parameters->getString('classe'));
        $filter->described = self::yesNo($parameters->getString('description'));
        $filter->descriptionOrigin = self::known(DescriptionOrigin::tryFrom($descriptionOrigin), $descriptionOrigin);
        $filter->origin = self::known(LinkOrigin::tryFrom($origin), $origin);
        $filter->previewFailed = '1' === $parameters->getString('echec');
        $filter->sourceType = self::known(SourceType::tryFrom($sourceType), $sourceType);
        $filter->sort = self::known(AdminLinkSort::tryFrom($sort), $sort) ?? AdminLinkSort::Added;
        $filter->ascending = '1' === $parameters->getString('croissant');

        return $filter;
    }

    /** @return array<string, string> paramètres de route des seuls filtres actifs, pour revenir sur la même liste */
    public function toQuery(): array
    {
        return array_filter(
            [
                'q' => trim($this->q),
                'annonce' => self::toYesNo($this->announced),
                'classe' => self::toYesNo($this->classified),
                'description' => self::toYesNo($this->described),
                'provenance' => $this->descriptionOrigin->value ?? '',
                'origine' => $this->origin->value ?? '',
                'echec' => $this->previewFailed ? '1' : '',
                'type' => $this->sourceType->value ?? '',
                'tri' => AdminLinkSort::Added === $this->sort ? '' : $this->sort->value,
                'croissant' => $this->ascending ? '1' : '',
            ],
            static fn(string $value): bool => '' !== $value,
        );
    }

    private static function yesNo(string $value): ?bool
    {
        return match ($value) {
            '' => null,
            '1' => true,
            '0' => false,
            default => throw new InvalidFilterException($value),
        };
    }

    private static function toYesNo(?bool $value): string
    {
        return match ($value) {
            null => '',
            true => '1',
            false => '0',
        };
    }

    /**
     * @template T of \BackedEnum
     *
     * @param T|null $case
     *
     * @return T|null
     */
    private static function known(?\BackedEnum $case, string $value): ?\BackedEnum
    {
        if ('' === $value) {
            return null;
        }

        return $case ?? throw new InvalidFilterException($value);
    }
}
