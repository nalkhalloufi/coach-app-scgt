<?php

namespace App\Repository;

use App\Entity\Joueur;
use App\Entity\Presence;
use App\Entity\Saison;
use App\Enum\StatutPresence;
use App\Enum\StatutSeance;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Presence>
 */
class PresenceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Presence::class);
    }

    /**
     * Présences du joueur sur les séances non annulées de la saison, les plus récentes d'abord.
     *
     * @return list<Presence>
     */
    public function findParJoueur(Joueur $joueur, Saison $saison): array
    {
        return $this->createQueryBuilder('p')
            ->addSelect('s', 'c')
            ->join('p.seance', 's')
            ->join('s.categorie', 'c')
            ->where('p.joueur = :joueur')
            ->andWhere('c.saison = :saison')
            ->andWhere('s.statut = :prevue')
            ->setParameter('joueur', $joueur)
            ->setParameter('saison', $saison)
            ->setParameter('prevue', StatutSeance::PREVUE)
            ->orderBy('s.date', 'DESC')
            ->addOrderBy('s.heureDebut', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @param list<Presence> $presences
     *
     * @return array{seances: int, presents: int, absents: int, justifies: int, taux: ?int}
     */
    public static function bilan(array $presences): array
    {
        $compte = static fn (StatutPresence $statut) => \count(array_filter($presences, static fn (Presence $p) => $p->getStatut() === $statut));
        $total = \count($presences);
        $presents = $compte(StatutPresence::PRESENT);

        return [
            'seances' => $total,
            'presents' => $presents,
            'absents' => $compte(StatutPresence::ABSENT),
            'justifies' => $compte(StatutPresence::JUSTIFIE),
            'taux' => $total ? (int) round(100 * $presents / $total) : null,
        ];
    }
}
