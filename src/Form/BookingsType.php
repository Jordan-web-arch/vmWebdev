<?php

namespace App\Form;

use App\Entity\Bookings;
use App\Entity\Menus;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('event_type', ChoiceType::class, [
                'choices' => [
                    'Wedding' => 'Wedding',
                    'Conference' => 'Conference',
                    'Party' => 'Party',
                    'Meeting' => 'Meeting',
                ],
                'placeholder' => 'Select Event Type',
            ])
            ->add('event_date', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('event_location')
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Pending' => 'Pending',
                    'Confirmed' => 'Confirmed',
                    'Cancelled' => 'Cancelled',
                ],
            ])
            ->add('created_at', DateTimeType::class, [
                'widget' => 'single_text',
            ])
            ->add('menu_id', EntityType::class, [
                'class' => Menus::class,
                'choice_label' => 'menu_name',
                'multiple' => true,
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Bookings::class,
        ]);
    }
}
