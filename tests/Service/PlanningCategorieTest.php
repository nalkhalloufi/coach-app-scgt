<?php

namespace App\Tests\Service;

use App\Entity\Categorie;
use App\Entity\CreneauType;
use App\Entity\Joueur;
use App\Entity\PeriodeSansEntrainement;
use App\Entity\Presence;
use App\Entity\Saison;
use App\Entity\Seance;
use App\Enum\JourSemaine;
use App\Repository\SeanceRepository;
use App\Service\PlanningCategorie;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

final class PlanningCategorieTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $em;
    private PlanningCategorie $planning;
    private Categorie $categorie;
    private CreneauType $creneau;

    protected function setUp(): void
    {
        self::mockTime('2030-08-15 12:00');
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->planning = self::getContainer()->get(PlanningCategorie::class);

        $saison = (new Saison())->setLibelle('2030-2031')
            ->setDateDebut(new \DateTimeImmutable('2030-07-01'))
            ->setDateFin(new \DateTimeImmutable('2031-06-30'));
        $this->categorie = (new Categorie())->setSaison($saison)->setNom('U13')->setAnneesNaissance([2018]);

        // Mardis de septembre 2030 : 3, 10, 17, 24 ; semaine du 17 sans entraînement
        $this->creneau = (new CreneauType())
            ->setCategorie($this->categorie)
            ->setJourSemaine(JourSemaine::MARDI)
            ->setHeureDebut(new \DateTimeImmutable('18:00'))
            ->setHeureFin(new \DateTimeImmutable('19:30'))
            ->setLieu('Stade')
            ->setDateDebut(new \DateTimeImmutable('2030-09-01'))
            ->setDateFin(new \DateTimeImmutable('2030-09-30'));
        $periode = (new PeriodeSansEntrainement())
            ->setCategorie($this->categorie)
            ->setMotif('Stage')
            ->setDateDebut(new \DateTimeImmutable('2030-09-15'))
            ->setDateFin(new \DateTimeImmutable('2030-09-21'));

        foreach ([$saison, $this->categorie, $this->creneau, $periode] as $objet) {
            $this->em->persist($objet);
        }
        $this->em->flush();
    }

    public function testGenereLesSeancesEnSautantLesPeriodesSansEntrainement(): void
    {
        self::assertSame(['creees' => 3, 'supprimees' => 0], $this->planning->synchroniser($this->categorie));
        self::assertSame(['2030-09-03', '2030-09-10', '2030-09-24'], $this->dates());

        // Relancer ne crée pas de doublons
        self::assertSame(['creees' => 0, 'supprimees' => 0], $this->planning->synchroniser($this->categorie));
    }

    public function testChangerLeJourConserveLesSeancesSaisies(): void
    {
        $this->planning->synchroniser($this->categorie);
        $this->saisirPresence('2030-09-03');

        $this->creneau->setJourSemaine(JourSemaine::JEUDI)->setHeureDebut(new \DateTimeImmutable('17:00'));
        $this->em->flush();

        // Jeudis 5, 12, 26 créés (19 dans la période) ; mardis 10 et 24 supprimés ; le 3 est conservé
        self::assertSame(['creees' => 3, 'supprimees' => 2], $this->planning->synchroniser($this->categorie));
        self::assertSame(['2030-09-03', '2030-09-05', '2030-09-12', '2030-09-26'], $this->dates());

        $seances = $this->seances();
        self::assertSame('18:00', $seances[0]->getHeureDebut()->format('H:i'), 'la séance saisie garde ses horaires');
        self::assertSame('17:00', $seances[1]->getHeureDebut()->format('H:i'), 'les séances à venir prennent les nouveaux horaires');
    }

    public function testUneSeanceAnnuleeNEstPasRecreeeNiSupprimee(): void
    {
        $this->planning->synchroniser($this->categorie);
        $this->seances()[1]->annuler('Météo');
        $this->em->flush();

        $this->planning->synchroniser($this->categorie);

        self::assertCount(3, $this->seances());
        self::assertTrue($this->seances()[1]->isAnnulee());
    }

    public function testSupprimerUnCreneauGardeLesSeancesSaisiesCommeExceptionnelles(): void
    {
        $this->planning->synchroniser($this->categorie);
        $this->saisirPresence('2030-09-10');

        $this->planning->supprimerCreneau($this->creneau);

        $seances = $this->seances();
        self::assertCount(1, $seances);
        self::assertSame('2030-09-10', $seances[0]->getDate()->format('Y-m-d'));
        self::assertTrue($seances[0]->isExceptionnelle());
    }

    public function testLesSeancesExceptionnellesNeSontPasTouchees(): void
    {
        $exceptionnelle = (new Seance())
            ->setCategorie($this->categorie)
            ->setDate(new \DateTimeImmutable('2030-09-18'))
            ->setHeureDebut(new \DateTimeImmutable('10:00'))
            ->setHeureFin(new \DateTimeImmutable('12:00'));
        $this->em->persist($exceptionnelle);
        $this->em->flush();

        $this->planning->synchroniser($this->categorie);

        self::assertContains('2030-09-18', $this->dates());
    }

    private function saisirPresence(string $date): void
    {
        $joueur = $this->em->getRepository(Joueur::class)->findOneBy([]);
        $seance = array_values(array_filter($this->seances(), static fn (Seance $s) => $s->getDate()->format('Y-m-d') === $date))[0];
        $seance->addPresence(new Presence($joueur));
        $this->em->flush();
    }

    /** @return list<Seance> */
    private function seances(): array
    {
        return self::getContainer()->get(SeanceRepository::class)->findParCategorie($this->categorie);
    }

    /** @return list<string> */
    private function dates(): array
    {
        return array_map(static fn (Seance $s) => $s->getDate()->format('Y-m-d'), $this->seances());
    }
}
