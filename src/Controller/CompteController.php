<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace client. Protégé dans config/packages/security.yaml (access_control => ROLE_USER).
 */
final class CompteController extends AbstractController
{
    #[Route('/mon-compte', name: 'app_compte', methods: ['GET'])]
    public function compte(ReservationRepository $reservationRepository): Response
    {
        // L'espace client n'est pas fait pour l'admin : il a son tableau de bord
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        $reservations = $reservationRepository->findByClient($this->getUser());

        return $this->render('compte/index.html.twig', [
            'nbReservations' => count($reservations),
            'dernieres' => array_slice($reservations, 0, 3),
        ]);
    }

    #[Route('/mes-reservations', name: 'app_mes_reservations', methods: ['GET'])]
    public function mesReservations(ReservationRepository $reservationRepository): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin_dashboard');
        }

        return $this->render('compte/reservations.html.twig', [
            // On récupère UNIQUEMENT les réservations du client connecté
            'reservations' => $reservationRepository->findByClient($this->getUser()),
        ]);
    }

    #[Route('/mes-reservations/{id}/annuler', name: 'app_reservation_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(Reservation $reservation, Request $request, EntityManagerInterface $entityManager): Response
    {
        // Sécurité : un client ne peut annuler QUE ses propres réservations
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // Sécurité CSRF : on vérifie le jeton envoyé par le formulaire
        if (!$this->isCsrfTokenValid('annuler'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $this->addFlash('danger', 'Jeton de sécurité invalide, veuillez réessayer.');

            return $this->redirectToRoute('app_mes_reservations', [], Response::HTTP_SEE_OTHER);
        }

        if ($reservation->getStatut() === Reservation::STATUT_EN_ATTENTE) {
            $reservation->setStatut(Reservation::STATUT_ANNULEE);
            $entityManager->flush();
            $this->addFlash('success', 'Votre réservation a été annulée.');
        } else {
            $this->addFlash('warning', 'Seules les réservations en attente peuvent être annulées.');
        }

        return $this->redirectToRoute('app_mes_reservations', [], Response::HTTP_SEE_OTHER);
    }
}
