<?php

namespace App\Service;

use App\Entity\Categorie;
use App\Entity\CreneauType;
use App\Entity\PeriodeSansEntrainement;
use App\Entity\Seance;
use App\Repository\CreneauTypeRepository;
use App\Repository\PeriodeSansEntrainementRepository;
use App\Repository\SeanceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;

/**
 * Tient les séances d'une catégorie à jour à partir de ses créneaux types et de ses
 * périodes sans entraînement. À appeler après chaque modification du planning.
 *
 * Règles :
 * - une séance attendue et absente est créée (y compris dans le passé : elle apparaît « à compléter ») ;
 * - une séance issue d'un créneau qui n'est plus attendue (créneau supprimé ou modifié, période
 *   sans entraînement ajoutée) est supprimée, sauf si des présences ont déjà été saisies ;
 * - les séances à venir non saisies reprennent les horaires et le lieu de leur créneau ;
 * - les séances exceptionnelles et les annulations ne sont jamais touchées.
 */
final class PlanningCategorie
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly CreneauTypeRepository $creneaux,
        private readonly PeriodeSansEntrainementRepository $periodes,
        private readonly SeanceRepository $seances,
        private readonly ClockInterface $horloge,
    ) {
    }

    /**
     * @return array{creees: int, supprimees: int}
     */
    public function synchroniser(Categorie $categorie): array
    {
        $creneaux = $this->creneaux->findParCategorie($categorie);
        $periodes = $this->periodes->findParCategorie($categorie);
        $aujourdhui = $this->horloge->now()->format('Y-m-d');

        // Séances attendues, indexées par « idCreneau|date »
        $attendues = [];
        foreach ($creneaux as $creneau) {
            foreach ($this->dates($creneau, $periodes) as $date) {
                $attendues[$creneau->getId().'|'.$date->format('Y-m-d')] = [$creneau, $date];
            }
        }

        $supprimees = 0;
        foreach ($this->seances->findParCategorie($categorie) as $seance) {
            $creneau = $seance->getCreneauType();
            if (null === $creneau) {
                continue; // séance exceptionnelle
            }

            $cle = $creneau->getId().'|'.$seance->getDate()->format('Y-m-d');
            if (isset($attendues[$cle])) {
                unset($attendues[$cle]); // existe déjà
                if (!$seance->isSaisie() && $seance->getDate()->format('Y-m-d') >= $aujourdhui) {
                    $seance->appliquerCreneau();
                }
            } elseif (!$seance->isSaisie()) {
                $this->em->remove($seance);
                ++$supprimees;
            }
        }

        foreach ($attendues as [$creneau, $date]) {
            $this->em->persist(Seance::depuisCreneau($creneau, $date));
        }

        $this->em->flush();

        return ['creees' => \count($attendues), 'supprimees' => $supprimees];
    }

    /**
     * Supprime un créneau : ses séances non saisies disparaissent, les séances déjà saisies
     * sont conservées comme séances exceptionnelles.
     */
    public function supprimerCreneau(CreneauType $creneau): void
    {
        $categorie = $creneau->getCategorie();
        foreach ($this->seances->findBy(['creneauType' => $creneau]) as $seance) {
            if ($seance->isSaisie()) {
                $seance->setCreneauType(null);
            } else {
                $this->em->remove($seance);
            }
        }
        $this->em->remove($creneau);
        $this->em->flush();

        $this->synchroniser($categorie);
    }

    /**
     * @param list<PeriodeSansEntrainement> $periodes
     *
     * @return iterable<\DateTimeImmutable>
     */
    private function dates(CreneauType $creneau, array $periodes): iterable
    {
        $jour = $creneau->getJourSemaine()->value;
        $date = $creneau->getDateDebut();
        $decalage = ($jour - (int) $date->format('N') + 7) % 7;
        $date = $date->modify('+'.$decalage.' days');

        while ($date <= $creneau->getDateFin()) {
            if (!array_any($periodes, static fn (PeriodeSansEntrainement $p) => $p->contient($date))) {
                yield $date;
            }
            $date = $date->modify('+7 days');
        }
    }
}
