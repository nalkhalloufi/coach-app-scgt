<?php

namespace App\Repository;

use App\Entity\Categorie;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Saison;
use App\Entity\Utilisateur;
use Doctrine\ORM\QueryBuilder;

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
     * Catégories de la saison de l'utilisateur.
     *
     * @param bool|null $toutLeClub toutes les catégories (admins uniquement) ; null = toutes pour un admin,
     *                              ce qui convient aux formulaires. false = celles de ses affectations, même pour un admin.
     */
    public function qbGerees(Utilisateur $utilisateur, Saison $saison, ?bool $toutLeClub = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.saison = :saison')
            ->setParameter('saison', $saison)
            ->orderBy('c.nom', 'ASC');

        if (!$utilisateur->isAdmin() || false === $toutLeClub) {
            $qb->andWhere('EXISTS (SELECT 1 FROM App\Entity\AffectationCoach a WHERE a.categorie = c AND a.utilisateur = :utilisateur)')
                ->setParameter('utilisateur', $utilisateur);
        }

        return $qb;
    }

    /** @return list<Categorie> */
    public function findGerees(Utilisateur $utilisateur, Saison $saison, ?bool $toutLeClub = null): array
    {
        return $this->qbGerees($utilisateur, $saison, $toutLeClub)->getQuery()->getResult();
    }

    /** @return list<Categorie> */
    public function findBySaison(Saison $saison): array
    {
        return $this->findBy(['saison' => $saison], ['nom' => 'ASC']);
    }
}
