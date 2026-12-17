<?php

namespace App\Controller;

use App\Repository\CategorieRepository;
use App\Repository\EquipementRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(EquipementRepository $equipementRepository, CategorieRepository $categorieRepository): Response
    {
        return $this->render('home/index.html.twig', [
            'equipements' => $equipementRepository->findDerniers(8),
            'categories' => $categorieRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }
}
