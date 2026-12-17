<?php

namespace App\Repository;

use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Categorie>
 */
class CategorieRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Categorie::class);
    }

    /**
     * Statistique : nombre d'équipements par catégorie.
     */
    public function countEquipementsParCategorie(): array
    {
        return $this->getEntityManager()->createQuery('
            SELECT c.nom AS nom, COUNT(e.id) AS total
            FROM App\Entity\Categorie c
            LEFT JOIN c.equipements e
            GROUP BY c.id
            ORDER BY total DESC
        ')->getResult();
    }
}
