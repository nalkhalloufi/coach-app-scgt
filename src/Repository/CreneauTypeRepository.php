<?php

namespace App\Repository;

use App\Entity\CreneauType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Categorie;

/**
 * @extends ServiceEntityRepository<CreneauType>
 */
class CreneauTypeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CreneauType::class);
    }

    /** @return list<CreneauType> */
    public function findParCategorie(Categorie $categorie): array
    {
        return $this->findBy(['categorie' => $categorie], ['jourSemaine' => 'ASC', 'heureDebut' => 'ASC']);
    }
}
