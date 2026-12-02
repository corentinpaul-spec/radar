<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\AnnouncementChannel;
use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementChannelRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Un channel par cible réglable, indexé par la valeur de la cible ; vide : la cible suit le channel par défaut. */
final class AnnouncementRoutingType extends AbstractType
{
    public function __construct(
        private readonly AnnouncementChannelRepository $channelRepository,
    ) {}

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $channels = $this->channelRepository->findAllOrderedByName();
        $placeholder = sprintf('Channel par défaut (%s)', (string) ($options['default_channel'] ?? ''));
        foreach (AnnouncementTarget::routable() as $target) {
            $builder->add($target->value, EntityType::class, [
                'label' => $target->label(),
                'class' => AnnouncementChannel::class,
                'choices' => $channels,
                'choice_label' => 'name',
                'required' => false,
                'placeholder' => $placeholder,
                'attr' => ['data-test' => 'routing-' . $target->value],
            ]);
        }
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('default_channel');
        $resolver->setAllowedTypes('default_channel', 'string');
    }
}
