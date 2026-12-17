<?php

namespace App\Repository;

use App\Entity\Equipement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Equipement>
 */
class EquipementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipement::class);
    }

    /**
     * Recherche des équipements selon les critères de l'utilisateur.
     *
     * SÉCURITÉ (injection SQL) : les valeurs tapées par l'utilisateur ne sont JAMAIS
     * collées dans la requête. On utilise des paramètres (:motCle, :categorie, :prixMax)
     * et setParameter() => Doctrine fait une requête préparée (prepared statement).
     */
    public function rechercher(?string $motCle, ?int $categorieId, ?float $prixMax): array
    {
        $dql = 'SELECT e FROM App\Entity\Equipement e WHERE e.disponible = true';
        $parametres = [];

        if ($motCle) {
            $dql .= ' AND (e.nom LIKE :motCle OR e.description LIKE :motCle)';
            $parametres['motCle'] = '%'.$motCle.'%';
        }

        if ($categorieId) {
            $dql .= ' AND e.categorie = :categorie';
            $parametres['categorie'] = $categorieId;
        }

        if ($prixMax) {
            $dql .= ' AND e.prixParJour <= :prixMax';
            $parametres['prixMax'] = $prixMax;
        }

        $dql .= ' ORDER BY e.id DESC';

        $query = $this->getEntityManager()->createQuery($dql);
        foreach ($parametres as $nom => $valeur) {
            $query->setParameter($nom, $valeur);
        }

        return $query->getResult();
    }

    /**
     * Les derniers équipements disponibles (page d'accueil).
     */
    public function findDerniers(int $nombre): array
    {
        return $this->getEntityManager()->createQuery('
            SELECT e FROM App\Entity\Equipement e
            WHERE e.disponible = true
            ORDER BY e.id DESC
        ')
            ->setMaxResults($nombre)
            ->getResult();
    }
}
