<?php

namespace App\Repository;

use App\Entity\InscriptionSaison;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Categorie;
use App\Entity\Equipe;
use App\Entity\Saison;
use App\Enum\Poste;

/**
 * @extends ServiceEntityRepository<InscriptionSaison>
 */
class InscriptionSaisonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InscriptionSaison::class);
    }

    /**
     * Recherche dans tout le club pour une saison : nom, prénom, licence ou équipe (« u13b »).
     *
     * @return list<InscriptionSaison>
     */
    public function rechercher(
        Saison $saison,
        ?string $texte = null,
        ?Categorie $categorie = null,
        ?Equipe $equipe = null,
        ?Poste $poste = null,
        int $limite = 200,
    ): array {
        $qb = $this->createQueryBuilder('i')
            ->join('i.joueur', 'j')
            ->join('i.categorie', 'c')
            ->leftJoin('i.equipeHabituelle', 'e')
            ->addSelect('j', 'c', 'e')
            ->where('i.saison = :saison')
            ->andWhere('j.actif = true')
            ->setParameter('saison', $saison)
            ->orderBy('j.prenom', 'ASC')
            ->addOrderBy('j.nom', 'ASC')
            ->setMaxResults($limite);

        foreach (preg_split('/\s+/', trim((string) $texte), -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $n => $mot) {
            $param = ':mot'.$n;
            $qb->andWhere($qb->expr()->orX(
                "LOWER(j.prenom) LIKE $param",
                "LOWER(j.nom) LIKE $param",
                "LOWER(COALESCE(j.numeroLicence, '')) LIKE $param",
                "LOWER(CONCAT(c.nom, COALESCE(e.nom, ''))) LIKE $param",
            ))->setParameter('mot'.$n, '%'.mb_strtolower(addcslashes($mot, '%_')).'%');
        }

        if ($categorie) {
            $qb->andWhere('i.categorie = :categorie')->setParameter('categorie', $categorie);
        }
        if ($equipe) {
            $qb->andWhere('i.equipeHabituelle = :equipe')->setParameter('equipe', $equipe);
        }
        if ($poste) {
            $qb->andWhere('j.poste = :poste')->setParameter('poste', $poste);
        }

        return $qb->getQuery()->getResult();
    }

    /** @return list<InscriptionSaison> joueurs de la catégorie, triés par prénom */
    public function findParCategorie(Categorie $categorie): array
    {
        return $this->rechercher($categorie->getSaison(), categorie: $categorie, limite: 500);
    }

    /** @return array<int, int> nombre de joueurs actifs par identifiant de catégorie */
    public function compterParCategorie(Saison $saison): array
    {
        $lignes = $this->createQueryBuilder('i')
            ->select('IDENTITY(i.categorie) AS categorie, COUNT(i.id) AS total')
            ->join('i.joueur', 'j')
            ->where('i.saison = :saison')
            ->andWhere('j.actif = true')
            ->setParameter('saison', $saison)
            ->groupBy('i.categorie')
            ->getQuery()
            ->getArrayResult();

        return array_column(array_map(static fn (array $l) => ['id' => (int) $l['categorie'], 'total' => (int) $l['total']], $lignes), 'total', 'id');
    }
}
