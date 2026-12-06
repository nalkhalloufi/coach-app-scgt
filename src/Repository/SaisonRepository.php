<?php

namespace App\Repository;

use App\Entity\Saison;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Saison>
 */
class SaisonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Saison::class);
    }

    public function findActive(): ?Saison
    {
        return $this->findOneBy(['active' => true]);
    }

    /**
     * Une seule saison active (index unique partiel en base) : à appeler avant d'enregistrer
     * une saison activée, nouvelle ou existante.
     */
    public function desactiverAutres(Saison $saison): void
    {
        $qb = $this->createQueryBuilder('s')
            ->update()
            ->set('s.active', ':faux')
            ->where('s.active = true')
            ->setParameter('faux', false);

        if (null !== $saison->getId()) {
            $qb->andWhere('s.id != :id')->setParameter('id', $saison->getId());
        }

        $qb->getQuery()->execute();
    }
}
