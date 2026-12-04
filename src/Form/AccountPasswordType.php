<?php

declare(strict_types=1);

namespace App\Form;

use App\Form\Model\AccountPassword;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class AccountPasswordType extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('currentPassword', PasswordType::class, [
            'label' => 'Mot de passe actuel',
            'attr' => ['autocomplete' => 'current-password', 'data-test' => 'account-current-password'],
        ])->add('newPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'invalid_message' => 'Les deux saisies du nouveau mot de passe diffèrent.',
            'first_options' => [
                'label' => 'Nouveau mot de passe',
                'help' => '12 caractères minimum. Un mot de passe déjà paru dans une fuite connue est refusé.',
                'attr' => ['autocomplete' => 'new-password', 'data-test' => 'account-new-password'],
            ],
            'second_options' => [
                'label' => 'Confirmez le nouveau mot de passe',
                'attr' => ['autocomplete' => 'new-password', 'data-test' => 'account-new-password-confirm'],
            ],
        ]);
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => AccountPassword::class,
        ]);
    }
}
