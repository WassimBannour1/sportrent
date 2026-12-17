<?php

namespace App\Controller\Admin;

use App\Entity\Reservation;
use App\Form\ReservationType;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/reservation')]
final class ReservationController extends AbstractController
{
    #[Route(name: 'app_admin_reservation_index', methods: ['GET'])]
    public function index(Request $request, ReservationRepository $reservationRepository): Response
    {
        // Filtre optionnel par statut (?statut=en_attente). On n'accepte que les valeurs connues.
        $statut = $request->query->getString('statut');
        $criteres = in_array($statut, Reservation::STATUTS, true) ? ['statut' => $statut] : [];

        return $this->render('admin/reservation/index.html.twig', [
            'reservations' => $reservationRepository->findBy($criteres, ['createdAt' => 'DESC']),
            'statutActif' => $criteres ? $statut : null,
        ]);
    }

    #[Route('/new', name: 'app_admin_reservation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, ReservationRepository $reservationRepository): Response
    {
        $reservation = new Reservation();
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($this->periodeLibre($reservation, $reservationRepository)) {
                $reservation->calculerPrixTotal();
                $entityManager->persist($reservation);
                $entityManager->flush();

                $this->addFlash('success', 'Réservation ajoutée.');

                return $this->redirectToRoute('app_admin_reservation_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('admin/reservation/new.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('admin/reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_reservation_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Reservation $reservation, EntityManagerInterface $entityManager, ReservationRepository $reservationRepository): Response
    {
        $form = $this->createForm(ReservationType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($this->periodeLibre($reservation, $reservationRepository)) {
                $reservation->calculerPrixTotal();
                $entityManager->flush();

                $this->addFlash('success', 'Réservation modifiée.');

                return $this->redirectToRoute('app_admin_reservation_index', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('admin/reservation/edit.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    /**
     * Bouton rapide "Confirmer" / "Annuler" depuis la liste (POST + jeton CSRF).
     */
    #[Route('/{id}/statut', name: 'app_admin_reservation_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changerStatut(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        $statut = $request->getPayload()->getString('statut');

        if ($this->isCsrfTokenValid('statut'.$reservation->getId(), $request->getPayload()->getString('_token'))
            && in_array($statut, Reservation::STATUTS, true)) {
            $reservation->setStatut($statut);
            $entityManager->flush();
            $this->addFlash('success', 'Statut mis à jour : '.$reservation->getStatutLibelle().'.');
        }

        return $this->redirectToRoute('app_admin_reservation_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}', name: 'app_admin_reservation_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($reservation);
            $entityManager->flush();
            $this->addFlash('success', 'Réservation supprimée.');
        }

        return $this->redirectToRoute('app_admin_reservation_index', [], Response::HTTP_SEE_OTHER);
    }

    private function periodeLibre(Reservation $reservation, ReservationRepository $reservationRepository): bool
    {
        if ($reservation->getStatut() !== Reservation::STATUT_ANNULEE && $reservationRepository->estDejaReserve($reservation)) {
            $this->addFlash('danger', 'Cet équipement est déjà réservé sur cette période.');

            return false;
        }

        return true;
    }
}
