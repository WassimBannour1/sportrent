<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Les réservations d'un client (page "Mes réservations").
     */
    public function findByClient(User $user): array
    {
        return $this->getEntityManager()->createQuery('
            SELECT r FROM App\Entity\Reservation r
            WHERE r.user = :user
            ORDER BY r.createdAt DESC
        ')
            ->setParameter('user', $user)
            ->getResult();
    }

    /**
     * Vérifie si l'équipement est déjà réservé sur la période demandée.
     * Deux périodes se chevauchent si : debut1 <= fin2 ET fin1 >= debut2.
     * Les réservations annulées ne comptent pas.
     */
    public function estDejaReserve(Reservation $reservation): bool
    {
        $dql = 'SELECT COUNT(r.id) FROM App\Entity\Reservation r
            WHERE r.equipement = :equipement
            AND r.statut != :annulee
            AND r.dateDebut <= :fin
            AND r.dateFin >= :debut';

        // En modification (admin), on ne compare pas la réservation avec elle-même
        if ($reservation->getId()) {
            $dql .= ' AND r.id != :id';
        }

        $query = $this->getEntityManager()->createQuery($dql)
            ->setParameter('equipement', $reservation->getEquipement())
            ->setParameter('annulee', Reservation::STATUT_ANNULEE)
            ->setParameter('debut', $reservation->getDateDebut())
            ->setParameter('fin', $reservation->getDateFin());

        if ($reservation->getId()) {
            $query->setParameter('id', $reservation->getId());
        }

        return $query->getSingleScalarResult() > 0;
    }

    // ---------------- Statistiques (dashboard admin) ----------------

    public function countParStatut(): array
    {
        $lignes = $this->getEntityManager()->createQuery('
            SELECT r.statut AS statut, COUNT(r.id) AS total
            FROM App\Entity\Reservation r
            GROUP BY r.statut
        ')->getResult();

        // On renvoie un tableau simple : ['en_attente' => 3, 'confirmee' => 5, ...]
        $resultat = [];
        foreach (Reservation::STATUTS as $statut) {
            $resultat[$statut] = 0;
        }
        foreach ($lignes as $ligne) {
            $resultat[$ligne['statut']] = (int) $ligne['total'];
        }

        return $resultat;
    }

    public function chiffreAffaires(): float
    {
        return (float) $this->getEntityManager()->createQuery('
            SELECT SUM(r.prixTotal) FROM App\Entity\Reservation r
            WHERE r.statut = :confirmee
        ')
            ->setParameter('confirmee', Reservation::STATUT_CONFIRMEE)
            ->getSingleScalarResult();
    }

    public function topEquipements(int $nombre): array
    {
        return $this->getEntityManager()->createQuery('
            SELECT e.nom AS nom, COUNT(r.id) AS total
            FROM App\Entity\Reservation r
            JOIN r.equipement e
            GROUP BY e.id
            ORDER BY total DESC
        ')
            ->setMaxResults($nombre)
            ->getResult();
    }

    public function findDernieres(int $nombre): array
    {
        return $this->getEntityManager()->createQuery('
            SELECT r FROM App\Entity\Reservation r
            ORDER BY r.createdAt DESC
        ')
            ->setMaxResults($nombre)
            ->getResult();
    }
}
