<?php

namespace App\DataFixtures;

use App\Entity\Categorie;
use App\Entity\Equipement;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration. Commande : php bin/console doctrine:fixtures:load
 * (ATTENTION : vide la base avant de la remplir)
 */
class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $hasher,
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDir,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // ---------- Utilisateurs ----------
        $admin = new User();
        $admin->setEmail('admin@gmail.com')
            ->setPrenom('Admin')
            ->setNom('SportRent')
            ->setTelephone('70000000')
            ->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, 'admin123'));
        $manager->persist($admin);

        $clients = [];
        foreach ([['wissem@gmail.com', 'Wissem', 'Ben Salah', '22123456', 'wissem123'], ['ahmed@gmail.com', 'Ahmed', 'Trabelsi', '98765432', 'ahmed123']] as [$email, $prenom, $nom, $tel, $motDePasse]) {
            $client = new User();
            $client->setEmail($email)->setPrenom($prenom)->setNom($nom)->setTelephone($tel);
            $client->setPassword($this->hasher->hashPassword($client, $motDePasse));
            $manager->persist($client);
            $clients[] = $client;
        }

        // ---------- Catégories ----------
        $categories = [];
        foreach (['Vélos', 'Sports nautiques', 'Camping & Randonnée', 'Sports de raquette et ballon'] as $nom) {
            $categorie = (new Categorie())->setNom($nom);
            $manager->persist($categorie);
            $categories[$nom] = $categorie;
        }

        // ---------- Équipements : [nom, catégorie, prix/jour, image, description] ----------
        $donnees = [
            ['VTT tout suspendu 27.5"', 'Vélos', 25, 'vtt.jpg', 'VTT robuste avec suspension avant et arrière, 21 vitesses. Idéal pour les sentiers et la montagne. Casque fourni.'],
            ['Vélo de route carbone', 'Vélos', 30, 'velo-route.jpg', 'Vélo de route léger en carbone, parfait pour les longues sorties sur route. Tailles M et L disponibles.'],
            ['Vélo électrique urbain', 'Vélos', 45, 'velo-electrique.jpg', 'Vélo à assistance électrique, autonomie de 60 km. Chargeur et antivol inclus.'],
            ['Kayak 2 places', 'Sports nautiques', 40, 'kayak.jpg', 'Kayak de mer stable pour 2 personnes, livré avec 2 pagaies et 2 gilets de sauvetage.'],
            ['Planche de paddle gonflable', 'Sports nautiques', 35, 'paddle.jpg', 'Stand up paddle gonflable de 3m20 avec pompe, pagaie réglable et leash de sécurité.'],
            ['Équipement de plongée', 'Sports nautiques', 15, 'plongee.jpg', 'Kit masque, tuba et palmes. Plusieurs tailles disponibles. Désinfecté après chaque location.'],
            ['Tente 4 places', 'Camping & Randonnée', 20, 'tente.jpg', 'Tente familiale imperméable pour 4 personnes, montage rapide en 10 minutes.'],
            ['Sac à dos de randonnée 60L', 'Camping & Randonnée', 8, 'sac-a-dos.jpg', 'Grand sac à dos avec dos ventilé et housse de pluie, pour les randonnées de plusieurs jours.'],
            ['Kit de randonnée (bâtons + lampe)', 'Camping & Randonnée', 6, 'randonnee.jpg', 'Paire de bâtons télescopiques et lampe frontale LED rechargeable.'],
            ['Raquettes de tennis (paire)', 'Sports de raquette et ballon', 10, 'tennis.jpg', 'Deux raquettes de tennis adultes et un tube de 4 balles neuves.'],
            ['Kit de padel', 'Sports de raquette et ballon', 12, 'padel.jpg', 'Deux raquettes de padel et 3 balles. Parfait pour découvrir ce sport.'],
            ['Kit de volley-ball de plage', 'Sports de raquette et ballon', 10, 'volley.jpg', 'Filet de beach-volley avec poteaux, ballon officiel et lignes de terrain.'],
        ];

        $dossierUploads = $this->publicDir.'/uploads/equipements';
        $equipements = [];
        foreach ($donnees as [$nom, $categorie, $prix, $image, $description]) {
            // On copie l'image de démo dans le dossier des uploads
            $nomFichier = pathinfo($image, PATHINFO_FILENAME).'-demo.jpg';
            copy($this->publicDir.'/images/demo/'.$image, $dossierUploads.'/'.$nomFichier);

            $equipement = (new Equipement())
                ->setNom($nom)
                ->setCategorie($categories[$categorie])
                ->setPrixParJour($prix)
                ->setDescription($description)
                ->setImage($nomFichier)
                ->setDisponible(true);
            $manager->persist($equipement);
            $equipements[] = $equipement;
        }

        // ---------- Réservations : [client, équipement, début (jours depuis aujourd'hui), durée, statut] ----------
        $reservations = [
            [0, 0, 3, 2, Reservation::STATUT_EN_ATTENTE],
            [0, 3, 10, 1, Reservation::STATUT_CONFIRMEE],
            [0, 6, -20, 3, Reservation::STATUT_CONFIRMEE],
            [1, 0, -10, 2, Reservation::STATUT_CONFIRMEE],
            [1, 4, 5, 2, Reservation::STATUT_EN_ATTENTE],
            [1, 9, -5, 1, Reservation::STATUT_ANNULEE],
            [1, 3, -30, 2, Reservation::STATUT_CONFIRMEE],
        ];

        foreach ($reservations as [$c, $e, $debut, $duree, $statut]) {
            $reservation = new Reservation();
            $reservation->setUser($clients[$c])
                ->setEquipement($equipements[$e])
                ->setDateDebut(new \DateTime(sprintf('%+d days', $debut)))
                ->setDateFin(new \DateTime(sprintf('%+d days', $debut + $duree - 1)))
                ->setStatut($statut);
            $reservation->calculerPrixTotal();
            $manager->persist($reservation);
        }

        $manager->flush();
    }
}
