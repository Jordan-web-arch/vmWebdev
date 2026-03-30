<?php

namespace App\Form;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class UserType extends AbstractType
{
    private Security $security;

    public function __construct(Security $security)
    {
        $this->security = $security;
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $currentUser = $this->security->getUser();

        // 🔐 Default: STAFF can assign USER only
        $roleChoices = [
            'User' => 'ROLE_USER',
        ];

        // 🔐 ADMIN can assign all roles
        if ($currentUser && in_array('ROLE_ADMIN', $currentUser->getRoles(), true)) {
            $roleChoices = [
                'Admin' => 'ROLE_ADMIN',
                'Staff' => 'ROLE_STAFF',
                'User'  => 'ROLE_USER',
            ];
        }

        $builder
            ->add('username', EmailType::class, [
                'label' => 'Email',
                'attr' => [
                    'placeholder' => 'Enter email',
                ],
            ])
            ->add('roles', ChoiceType::class, [
                'choices' => $roleChoices,
                'multiple' => true,
                'expanded' => false,
            ])
            ->add('plainPassword', PasswordType::class, [
                'mapped' => false,
                'required' => false,
                'label' => 'Password',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
        ]);
    }
}
