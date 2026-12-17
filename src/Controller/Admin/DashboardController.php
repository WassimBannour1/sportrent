<?php

namespace App\Controller\Admin;

use App\Repository\CategorieRepository;
use App\Repository\EquipementRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Tableau de bord admin avec les statistiques.
 * Tout /admin est réservé au ROLE_ADMIN (access_control dans security.yaml).
 */
final class DashboardController extends AbstractController
{
    #[Route('/admin', name: 'app_admin_dashboard', methods: ['GET'])]
    public function index(
        UserRepository $userRepository,
        EquipementRepository $equipementRepository,
        ReservationRepository $reservationRepository,
        CategorieRepository $categorieRepository,
    ): Response {
        $parStatut = $reservationRepository->countParStatut();

        return $this->render('admin/dashboard.html.twig', [
            'nbClients' => $userRepository->count([]),
            'nbEquipements' => $equipementRepository->count([]),
            'nbReservations' => array_sum($parStatut),
            'chiffreAffaires' => $reservationRepository->chiffreAffaires(),
            'parStatut' => $parStatut,
            'topEquipements' => $reservationRepository->topEquipements(5),
            'parCategorie' => $categorieRepository->countEquipementsParCategorie(),
            'dernieres' => $reservationRepository->findDernieres(5),
        ]);
    }
}
