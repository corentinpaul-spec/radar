<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Model\AnnouncementChannelSubmission;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AnnouncementChannelType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $creation = true === ($options['creation'] ?? true);

        $builder->add('name', TextType::class, [
            'label' => 'Nom',
            'attr' => ['placeholder' => 'Veille mobile', 'data-test' => 'channel-name'],
        ])->add('webhookUrl', TextType::class, [
            'label' => 'Adresse du webhook Google Chat',
            'required' => $creation,
            'help' => $creation
                ? 'Dans Google Chat : paramètres de l\'espace, Applications et intégrations, Webhooks.'
                : 'Laisser vide pour garder l\'adresse actuelle.',
            'attr' => [
                'placeholder' => 'https://chat.googleapis.com/v1/spaces/…/messages?key=…&token=…',
                'autocomplete' => 'off',
                'data-test' => 'channel-url',
            ],
        ]);
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AnnouncementChannelSubmission::class,
            'creation' => true,
            'validation_groups' => self::validationGroups(...),
        ]);
        $resolver->setAllowedTypes('creation', 'bool');
    }

    /** @return list<string> */
    private static function validationGroups(FormInterface $form): array
    {
        return (
            true === $form->getConfig()->getOption('creation')
                ? ['Default', AnnouncementChannelSubmission::CREATION]
                : ['Default']
        );
    }
}
