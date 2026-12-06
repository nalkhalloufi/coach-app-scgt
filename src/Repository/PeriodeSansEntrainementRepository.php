<?php

namespace App\Repository;

use App\Entity\PeriodeSansEntrainement;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Categorie;

/**
 * @extends ServiceEntityRepository<PeriodeSansEntrainement>
 */
class PeriodeSansEntrainementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PeriodeSansEntrainement::class);
    }

    /** @return list<PeriodeSansEntrainement> */
    public function findParCategorie(Categorie $categorie): array
    {
        return $this->findBy(['categorie' => $categorie], ['dateDebut' => 'ASC']);
    }
}
