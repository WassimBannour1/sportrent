<?php

namespace App\Form;

use App\Entity\Equipement;
use App\Entity\Reservation;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Formulaire de réservation côté ADMIN (le prix total est recalculé par le contrôleur).
 */
class ReservationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('user', EntityType::class, [
                'class' => User::class,
                'choice_label' => fn (User $user) => $user.' ('.$user->getEmail().')',
                'label' => 'Client',
                'placeholder' => '-- Choisir --',
            ])
            ->add('equipement', EntityType::class, [
                'class' => Equipement::class,
                'choice_label' => 'nom',
                'label' => 'Équipement',
                'placeholder' => '-- Choisir --',
            ])
            ->add('dateDebut', DateType::class, ['label' => 'Date de début', 'widget' => 'single_text'])
            ->add('dateFin', DateType::class, ['label' => 'Date de fin', 'widget' => 'single_text'])
            ->add('statut', ChoiceType::class, [
                'label' => 'Statut',
                'choices' => Reservation::STATUTS,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Reservation::class,
        ]);
    }
}
