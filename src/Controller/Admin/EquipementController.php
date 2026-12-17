<?php

namespace App\Controller\Admin;

use App\Entity\Equipement;
use App\Form\EquipementType;
use App\Repository\EquipementRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin/equipement')]
final class EquipementController extends AbstractController
{
    #[Route(name: 'app_admin_equipement_index', methods: ['GET'])]
    public function index(EquipementRepository $equipementRepository): Response
    {
        return $this->render('admin/equipement/index.html.twig', [
            'equipements' => $equipementRepository->findBy([], ['id' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_admin_equipement_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $equipement = new Equipement();
        $form = $this->createForm(EquipementType::class, $equipement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploaderPhoto($form, $equipement, $slugger);

            $entityManager->persist($equipement);
            $entityManager->flush();

            $this->addFlash('success', 'Équipement ajouté.');

            return $this->redirectToRoute('app_admin_equipement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/equipement/new.html.twig', [
            'equipement' => $equipement,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_equipement_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Equipement $equipement): Response
    {
        return $this->render('admin/equipement/show.html.twig', [
            'equipement' => $equipement,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_equipement_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Equipement $equipement, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $form = $this->createForm(EquipementType::class, $equipement);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploaderPhoto($form, $equipement, $slugger);

            $entityManager->flush();

            $this->addFlash('success', 'Équipement modifié.');

            return $this->redirectToRoute('app_admin_equipement_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/equipement/edit.html.twig', [
            'equipement' => $equipement,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_admin_equipement_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Equipement $equipement, EntityManagerInterface $entityManager): Response
    {
        // Jeton CSRF vérifié avant toute suppression
        if ($this->isCsrfTokenValid('delete'.$equipement->getId(), $request->getPayload()->getString('_token'))) {
            $this->supprimerFichierImage($equipement);
            $entityManager->remove($equipement);
            $entityManager->flush();
            $this->addFlash('success', 'Équipement supprimé.');
        }

        return $this->redirectToRoute('app_admin_equipement_index', [], Response::HTTP_SEE_OTHER);
    }

    /**
     * Upload de l'image (code du cours) : si une photo a été envoyée, on la renomme et on la déplace.
     */
    private function uploaderPhoto(FormInterface $form, Equipement $equipement, SluggerInterface $slugger): void
    {
        /** @var UploadedFile|null $photoFile */
        $photoFile = $form->get('photo')->getData();

        if ($photoFile) {
            // Nom "propre" + identifiant unique => pas de caractères dangereux, pas d'écrasement de fichier
            $filename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
            $originalname = $slugger->slug($filename)->lower();
            // guessExtension() devine l'extension à partir du CONTENU du fichier (pas du nom donné par l'utilisateur)
            $newFilename = $originalname.'-'.uniqid().'.'.$photoFile->guessExtension();

            try {
                $photoFile->move($this->getParameter('equipements_directory'), $newFilename);
            } catch (FileException $e) {
                $this->addFlash('danger', 'Erreur pendant l\'upload de l\'image.');

                return;
            }

            // On supprime l'ancienne image (en cas de modification)
            $this->supprimerFichierImage($equipement);
            $equipement->setImage($newFilename);
        }
    }

    private function supprimerFichierImage(Equipement $equipement): void
    {
        if ($equipement->getImage()) {
            $chemin = $this->getParameter('equipements_directory').'/'.$equipement->getImage();
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }
    }
}
