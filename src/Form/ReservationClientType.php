<?php

namespace App\Form;

use App\Entity\Reservation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\LessThanOrEqual;

/**
 * Formulaire de réservation côté client : seulement les 2 dates.
 * (l'équipement, le client, le prix et le statut sont remplis par le contrôleur)
 */
class ReservationClientType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('dateDebut', DateType::class, [
                'label' => 'Date de début',
                'widget' => 'single_text',
                'attr' => ['min' => (new \DateTime())->format('Y-m-d')], // contrôle côté navigateur (front)
                // contrôle côté serveur (back) : le seul qui compte vraiment pour la sécurité
                'constraints' => [
                    new GreaterThanOrEqual('today', message: 'La date de début ne peut pas être dans le passé.'),
                    new LessThanOrEqual('+1 year', message: 'Vous ne pouvez pas réserver plus d\'un an à l\'avance.'),
                ],
            ])
            ->add('dateFin', DateType::class, [
                'label' => 'Date de fin',
                'widget' => 'single_text',
                'attr' => ['min' => (new \DateTime())->format('Y-m-d')],
                // sans cette limite, on pouvait réserver plusieurs années d'un coup
                'constraints' => [
                    new LessThanOrEqual('+1 year', message: 'La date de fin ne peut pas dépasser un an à partir d\'aujourd\'hui.'),
                ],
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
