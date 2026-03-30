<?php

namespace App\Form;

use App\Entity\Menus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class MenusType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('menu_id')
            ->add('menu_name')
            ->add('menu_type', ChoiceType::class, [
                'choices' => [
                    'Buffet' => 'Buffet',
                    'Plated' => 'Plated',
                    'Cocktail' => 'Cocktail',
                ],
            ])
            ->add('items')
            ->add('dietary_options')
            ->add('price_per_person')
            ->add('created_at', DateTimeType::class, [
                'widget' => 'single_text',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Menus::class,
        ]);
    }
}
