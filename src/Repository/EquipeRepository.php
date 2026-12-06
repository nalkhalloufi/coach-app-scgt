<?php

namespace App\Repository;

use App\Entity\Equipe;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Saison;
use App\Entity\Utilisateur;
use Doctrine\ORM\QueryBuilder;

/**
 * @extends ServiceEntityRepository<Equipe>
 */
class EquipeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Equipe::class);
    }

    /** Équipes des catégories gérées par l'utilisateur (voir CategorieRepository::qbGerees). */
    public function qbGerees(Utilisateur $utilisateur, Saison $saison): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e')
            ->join('e.categorie', 'c')
            ->addSelect('c')
            ->where('c.saison = :saison')
            ->setParameter('saison', $saison)
            ->orderBy('c.nom', 'ASC')
            ->addOrderBy('e.nom', 'ASC');

        if (!$utilisateur->isAdmin()) {
            $qb->andWhere('EXISTS (SELECT 1 FROM App\Entity\AffectationCoach a WHERE a.categorie = c AND a.utilisateur = :utilisateur)')
                ->setParameter('utilisateur', $utilisateur);
        }

        return $qb;
    }

    /** @return list<Equipe> */
    public function findBySaison(Saison $saison): array
    {
        return $this->createQueryBuilder('e')
            ->join('e.categorie', 'c')
            ->addSelect('c')
            ->where('c.saison = :saison')
            ->setParameter('saison', $saison)
            ->orderBy('c.nom', 'ASC')
            ->addOrderBy('e.nom', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
