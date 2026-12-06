<?php

namespace App\Repository;

use App\Entity\Seance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Categorie;
use App\Entity\Saison;
use App\Entity\Utilisateur;
use App\Enum\StatutSeance;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Seance>
 */
class SeanceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Seance::class);
    }

    /** @return list<Seance> toutes les séances de la catégorie, par date */
    public function findParCategorie(Categorie $categorie): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.categorie = :categorie')
            ->setParameter('categorie', $categorie)
            ->orderBy('s.date', 'ASC')
            ->addOrderBy('s.heureDebut', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Séances passées (ou commencées) des catégories gérées, non annulées et sans aucune présence saisie.
     *
     * @return list<Seance>
     */
    public function findACompleter(Utilisateur $utilisateur, Saison $saison, \DateTimeImmutable $maintenant): array
    {
        return $this->qbGerees($utilisateur, $saison)
            ->andWhere('s.statut = :prevue')
            ->andWhere('s.date < :aujourdhui OR (s.date = :aujourdhui AND s.heureDebut <= :heure)')
            ->andWhere('NOT EXISTS (SELECT 1 FROM App\Entity\Presence p WHERE p.seance = s)')
            ->setParameter('prevue', StatutSeance::PREVUE)
            ->setParameter('aujourdhui', $maintenant, 'date_immutable')
            ->setParameter('heure', $maintenant, 'time_immutable')
            ->orderBy('s.date', 'DESC')
            ->addOrderBy('s.heureDebut', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Seance> séances à venir des catégories gérées (y compris annulées), sur quelques jours */
    public function findAVenir(Utilisateur $utilisateur, Saison $saison, \DateTimeImmutable $maintenant, int $jours = 14): array
    {
        return $this->qbGerees($utilisateur, $saison)
            ->andWhere('s.date > :aujourdhui OR (s.date = :aujourdhui AND s.heureDebut > :heure)')
            ->andWhere('s.date <= :limite')
            ->setParameter('aujourdhui', $maintenant, 'date_immutable')
            ->setParameter('heure', $maintenant, 'time_immutable')
            ->setParameter('limite', $maintenant->modify('+'.$jours.' days'), 'date_immutable')
            ->orderBy('s.date', 'ASC')
            ->addOrderBy('s.heureDebut', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /** @return list<Seance> séances déjà saisies des catégories gérées, les plus récentes d'abord */
    public function findSaisiesRecentes(Utilisateur $utilisateur, Saison $saison, int $limite = 10): array
    {
        return $this->qbGerees($utilisateur, $saison)
            ->andWhere('EXISTS (SELECT 1 FROM App\Entity\Presence p WHERE p.seance = s)')
            ->orderBy('s.date', 'DESC')
            ->addOrderBy('s.heureDebut', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getResult();
    }

    private function qbGerees(Utilisateur $utilisateur, Saison $saison): QueryBuilder
    {
        $qb = $this->createQueryBuilder('s')
            ->join('s.categorie', 'c')
            ->addSelect('c')
            ->where('c.saison = :saison')
            ->setParameter('saison', $saison);

        if (!$utilisateur->isAdmin()) {
            $qb->andWhere('EXISTS (SELECT 1 FROM App\Entity\AffectationCoach a WHERE a.categorie = c AND a.utilisateur = :utilisateur)')
                ->setParameter('utilisateur', $utilisateur);
        }

        return $qb;
    }
}
