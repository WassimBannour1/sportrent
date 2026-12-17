<?php

namespace App\Controller;

use App\Entity\Equipement;
use App\Entity\Reservation;
use App\Form\ReservationClientType;
use App\Repository\CategorieRepository;
use App\Repository\EquipementRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Partie client : liste des équipements (avec recherche) + détail + réservation.
 */
final class CatalogueController extends AbstractController
{
    #[Route('/equipements', name: 'app_equipements', methods: ['GET'])]
    public function index(Request $request, EquipementRepository $equipementRepository, CategorieRepository $categorieRepository): Response
    {
        // Critères de recherche envoyés dans l'URL (?q=...&categorie=...&prixMax=...)
        // On force le bon type de données (filtrer les entrées)
        $motCle = mb_substr(trim($request->query->getString('q')), 0, 100);
        // (int) : une valeur vide ("Toutes les catégories") ou invalide devient 0 => pas de filtre
        $categorieId = (int) $request->query->get('categorie', 0);
        $prixMax = (float) $request->query->get('prixMax', 0);

        $equipements = $equipementRepository->rechercher(
            $motCle !== '' ? $motCle : null,
            $categorieId > 0 ? $categorieId : null,
            $prixMax > 0 ? $prixMax : null,
        );

        return $this->render('catalogue/index.html.twig', [
            'equipements' => $equipements,
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
            'motCle' => $motCle,
            'categorieId' => $categorieId,
            'prixMax' => $prixMax > 0 ? $prixMax : null,
        ]);
    }

    #[Route('/equipements/{id}', name: 'app_equipement_show', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function show(Equipement $equipement, Request $request, ReservationRepository $reservationRepository, EntityManagerInterface $entityManager): Response
    {
        if (!$equipement->isDisponible()) {
            throw $this->createNotFoundException('Équipement introuvable.');
        }

        // 1. Créer une instance de l'entité
        $reservation = new Reservation();
        $reservation->setEquipement($equipement);
        if ($this->getUser()) {
            $reservation->setUser($this->getUser());
        }

        // 2. Créer le formulaire (il contient un jeton CSRF caché automatiquement)
        $form = $this->createForm(ReservationClientType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            // Il faut être connecté pour réserver (sinon => page de connexion)
            $this->denyAccessUnlessGranted('ROLE_USER');

            // L'administrateur gère le site : il ne réserve pas
            if ($this->isGranted('ROLE_ADMIN')) {
                $this->addFlash('warning', 'Un administrateur ne peut pas réserver. Utilisez un compte client.');

                return $this->redirectToRoute('app_equipement_show', ['id' => $equipement->getId()]);
            }
        }

        // 3. Formulaire envoyé + données valides (dates, jeton CSRF...)
        if ($form->isSubmitted() && $form->isValid()) {
            if ($reservationRepository->estDejaReserve($reservation)) {
                $this->addFlash('danger', 'Désolé, cet équipement est déjà réservé sur cette période. Choisissez d\'autres dates.');
            } else {
                $reservation->calculerPrixTotal();
                $entityManager->persist($reservation);
                $entityManager->flush();

                $this->addFlash('success', 'Votre réservation a été enregistrée ! Elle est en attente de confirmation.');

                return $this->redirectToRoute('app_mes_reservations', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('catalogue/show.html.twig', [
            'equipement' => $equipement,
            'form' => $form,
        ]);
    }
}
