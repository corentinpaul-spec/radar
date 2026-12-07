<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\AnnouncementChannel;
use App\Enum\Type\AnnouncementTarget;
use App\Repository\AnnouncementChannelRepository;
use App\Repository\AnnouncementRuleRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

/** Channel qui reçoit le top hebdo, réglage actuel présélectionné ; vide : le top est désactivé (il ne suit pas le channel par défaut). */
final class WeeklyTopType extends AbstractType
{
    public function __construct(
        private readonly AnnouncementChannelRepository $channelRepository,
        private readonly AnnouncementRuleRepository $ruleRepository,
    ) {}

    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('channel', EntityType::class, [
            'label' => 'Channel du top hebdo',
            'class' => AnnouncementChannel::class,
            'choices' => $this->channelRepository->findAllOrderedByName(),
            'choice_label' => 'name',
            'required' => false,
            'placeholder' => 'Désactivé',
            'data' => $this->ruleRepository->findChannelFor(AnnouncementTarget::WeeklyTop),
            'attr' => ['data-test' => 'weekly-top-channel'],
        ]);
    }
}
