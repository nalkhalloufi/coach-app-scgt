<?php

namespace App\Tests\Controller;

use App\Entity\Categorie;
use App\Entity\InscriptionSaison;
use App\Entity\Joueur;
use App\Entity\Presence;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\MotifAbsence;
use App\Enum\StatutPresence;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

/**
 * Planning et présences, sur les données de démonstration.
 */
final class PresencesTest extends WebTestCase
{
    use ClockSensitiveTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testSaisieDesPresencesParDefautPresent(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $seance = $this->seanceACompleter('U13');

        $crawler = $this->client->request('GET', '/seances/'.$seance->getId());
        self::assertResponseIsSuccessful();
        $prenoms = $crawler->filter('.presence__nom strong')->each(static fn ($n) => $n->text());
        self::assertCount(24, $prenoms);
        $tries = $prenoms;
        sort($tries, \SORT_LOCALE_STRING);
        self::assertSame($tries, $prenoms, 'joueurs triés par prénom');
        self::assertCount(24, $crawler->filter('input[value="PRESENT"][checked]'), 'tous présents par défaut');

        // Le coach ne touche que deux joueurs
        $joueurs = $this->joueursDe('U13');
        $formulaire = $crawler->filter('form[data-controller="presences"]')->form();
        $formulaire['presences['.$joueurs[0]->getId().'][statut]']->select('ABSENT');
        $formulaire['presences['.$joueurs[1]->getId().'][statut]']->select('JUSTIFIE');
        $formulaire['presences['.$joueurs[1]->getId().'][motif]']->select('BLESSE');
        $this->client->submit($formulaire);

        self::assertResponseRedirects('/seances');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--succes', '22 présent(s), 1 absent(s), 1 justifié(s)');

        $this->em->clear();
        $seance = $this->em->find(Seance::class, $seance->getId());
        self::assertCount(24, $seance->getPresences());
        $justifie = $seance->getPresence($this->em->find(Joueur::class, $joueurs[1]->getId()));
        self::assertSame(StatutPresence::JUSTIFIE, $justifie->getStatut());
        self::assertSame(MotifAbsence::BLESSE, $justifie->getMotif());
        self::assertSame('coach.u13@scgt.test', $justifie->getSaisiPar()->getEmail());
    }

    public function testLaSeanceSaisieQuitteLaListeACompleter(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $seance = $this->seanceACompleter('U13');

        $crawler = $this->client->request('GET', '/seances');
        self::assertCount(1, $crawler->filter('a[href="/seances/'.$seance->getId().'"]'));

        $crawler = $this->client->request('GET', '/seances/'.$seance->getId());
        $this->client->submit($crawler->filter('form[data-controller="presences"]')->form());

        $crawler = $this->client->request('GET', '/seances');
        $aCompleter = $crawler->filter('h2')->reduce(static fn ($h) => str_starts_with($h->text(), 'À compléter'))->nextAll()->filter('ul')->first();
        self::assertCount(0, $aCompleter->filter('a[href="/seances/'.$seance->getId().'"]'));
    }

    public function testLaProchaineSeanceEstEnTete(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $crawler = $this->client->request('GET', '/seances');

        $enTete = $crawler->filter('.prochaine-seance');
        self::assertCount(1, $enTete);
        self::assertCount(1, $crawler->filter('h2')->reduce(static fn ($h) => str_starts_with($h->text(), 'À venir'))->first()->previousAll()->filter('.prochaine-seance'), 'avant la liste « À venir »');
        $lien = $enTete->filter('a')->attr('href');

        // C'est la plus proche des séances à venir non annulées, et elle n'est pas répétée dans la liste
        $prochaine = $this->em->getRepository(Seance::class)->createQueryBuilder('s')
            ->where('s.categorie = :categorie')
            ->andWhere("s.statut = 'PREVUE'")
            ->andWhere('s.date > CURRENT_DATE()')
            ->setParameter('categorie', $this->categorie('U14'))
            ->orderBy('s.date', 'ASC')
            ->addOrderBy('s.heureDebut', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        if ($prochaine->getDate()->format('Y-m-d') > date('Y-m-d')) {
            self::assertSame('/seances/'.$prochaine->getId(), $lien);
        }
        self::assertCount(1, $crawler->filter('a[href="'.$lien.'"]'));
    }

    public function testLaSeanceEnCoursResteEnTeteJusquALaFinMemeApresLAppel(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $seance = $this->em->getRepository(Seance::class)->createQueryBuilder('s')
            ->where('s.categorie = :categorie')
            ->andWhere("s.statut = 'PREVUE'")
            ->andWhere('s.date > CURRENT_DATE()')
            ->setParameter('categorie', $this->categorie('U14'))
            ->orderBy('s.date', 'ASC')
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $debut = $seance->getDebut();

        // 30 minutes après le début : séance en cours, appel pas encore fait
        self::mockTime($debut->modify('+30 minutes')->format('Y-m-d H:i'));
        $crawler = $this->client->request('GET', '/seances');
        self::assertSelectorTextContains('.prochaine-seance', 'En cours');
        self::assertSame('/seances/'.$seance->getId(), $crawler->filter('.prochaine-seance a')->attr('href'));

        // L'appel est fait : la séance reste en tête
        $crawler = $this->client->request('GET', '/seances/'.$seance->getId());
        $this->client->submit($crawler->filter('form[data-controller="presences"]')->form());
        $crawler = $this->client->request('GET', '/seances');
        self::assertSame('/seances/'.$seance->getId(), $crawler->filter('.prochaine-seance a')->attr('href'));
        self::assertSelectorTextContains('.prochaine-seance', 'Modifier les présences');
        self::assertCount(1, $crawler->filter('a[href="/seances/'.$seance->getId().'"]'), 'pas répétée dans les listes');
        $crawler = $this->client->request('GET', '/');
        self::assertSame('/seances/'.$seance->getId(), $crawler->filter('.prochaine-seance a')->attr('href'), 'même séance en tête de l\'accueil');
        self::assertSelectorTextContains('.prochaine-seance', 'En cours');

        // Après l'heure de fin : place à la séance suivante
        self::mockTime($seance->getFin()->modify('+1 minute')->format('Y-m-d H:i'));
        $crawler = $this->client->request('GET', '/seances');
        self::assertNotSame('/seances/'.$seance->getId(), $crawler->filter('.prochaine-seance a')->attr('href'));
        self::assertSelectorTextContains('.prochaine-seance', 'Prochaine séance');
        $crawler = $this->client->request('GET', '/');
        self::assertNotSame('/seances/'.$seance->getId(), $crawler->filter('.prochaine-seance a')->attr('href'));
    }

    public function testLaFicheJoueurMontreSesAbsences(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $absence = $this->em->getRepository(\App\Entity\Presence::class)->createQueryBuilder('p')
            ->join('p.seance', 's')
            ->where("p.statut = 'JUSTIFIE'")
            ->andWhere("s.statut = 'PREVUE'")
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $joueur = $absence->getJoueur();

        $crawler = $this->client->request('GET', '/joueurs/'.$joueur->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('.assiduite');
        self::assertGreaterThan(0, $crawler->filter('.absence--justifie')->count());
        self::assertCount(1, $crawler->filter('.liste-absences a[href="/seances/'.$absence->getSeance()->getId().'"]'));
        self::assertCount(0, $crawler->filter('.absence--present'), 'les présences ne sont pas listées');
    }

    public function testUnCoachNeSaisitPasLesPresencesDUneAutreCategorie(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $this->client->request('GET', '/seances/'.$this->seanceACompleter('U13')->getId());

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnnulerPuisRetablirUneSeance(): void
    {
        $this->connecter('adjoint.u13@scgt.test');
        $seance = $this->seanceACompleter('U13');

        $this->client->request('GET', '/seances/'.$seance->getId().'/annuler');
        $this->client->submitForm('Confirmer l\'annulation', ['motif' => 'Orage']);
        self::assertResponseRedirects('/seances');

        $this->client->request('GET', '/seances/'.$seance->getId());
        self::assertSelectorTextContains('.alerte--erreur', 'Séance annulée : Orage');
        self::assertSelectorNotExists('form[data-controller="presences"]');

        $this->client->submitForm('Rétablir la séance');
        $this->client->followRedirect();
        self::assertSelectorExists('form[data-controller="presences"]');
    }

    public function testAjouterPuisRetirerUnJoueurDUneAutreCategorie(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $seance = $this->seanceACompleter('U13');
        $invite = $this->joueursDe('U14')[0];

        $this->client->request('GET', '/seances/'.$seance->getId().'/ajouter-joueur?q='.urlencode($invite->getNom()));
        self::assertResponseIsSuccessful();
        $this->client->submit($this->client->getCrawler()->filter('form[action$="/inviter/'.$invite->getId().'"]')->form());
        $crawler = $this->client->followRedirect();

        self::assertCount(25, $crawler->filter('.presence'));
        self::assertSelectorTextContains('.presences', $invite->getPrenom().' '.$invite->getNom().' Autre catégorie');

        $this->client->submit($crawler->filter('form#retirer-'.$invite->getId())->form());
        $crawler = $this->client->followRedirect();
        self::assertCount(24, $crawler->filter('.presence'));
    }

    public function testCreerUnCreneauGenereLesSeances(): void
    {
        $this->connecter('coach.u11@scgt.test');
        $u11 = $this->categorie('U11');
        $avant = \count($this->em->getRepository(Seance::class)->findBy(['categorie' => $u11]));

        $this->client->request('GET', '/categories/'.$u11->getId().'/planning/creneaux/nouveau');
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Enregistrer', [
            'creneau_type[jourSemaine]' => '6',
            'creneau_type[heureDebut]' => '10:00',
            'creneau_type[heureFin]' => '11:30',
            'creneau_type[lieu]' => 'Stade de Gretz',
            'creneau_type[dateDebut]' => '2027-03-01',
            'creneau_type[dateFin]' => '2027-03-31',
        ]);

        self::assertResponseRedirects('/categories/'.$u11->getId().'/planning');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.alerte--succes', '4 séance(s) ajoutée(s)'); // samedis 6, 13, 20, 27 mars
        self::assertCount($avant + 4, $this->em->getRepository(Seance::class)->findBy(['categorie' => $u11]));
    }

    public function testLePlanningEstReserveAuxCoachsDeLaCategorie(): void
    {
        $this->connecter('coach.u11@scgt.test');
        $this->client->request('GET', '/categories/'.$this->categorie('U13')->getId().'/planning');

        self::assertResponseStatusCodeSame(403);
    }

    private function connecter(string $email): void
    {
        $this->client->loginUser($this->em->getRepository(Utilisateur::class)->findOneBy(['email' => $email]));
    }

    private function categorie(string $nom): Categorie
    {
        return $this->em->getRepository(Categorie::class)->createQueryBuilder('c')
            ->join('c.saison', 's')
            ->where('s.active = true')
            ->andWhere('c.nom = :nom')
            ->setParameter('nom', $nom)
            ->getQuery()
            ->getSingleResult();
    }

    /** Une séance passée, non annulée et sans présence (les fixtures en laissent deux par catégorie). */
    private function seanceACompleter(string $categorie): Seance
    {
        return $this->em->getRepository(Seance::class)->createQueryBuilder('s')
            ->where('s.categorie = :categorie')
            ->andWhere('s.date < CURRENT_DATE()')
            ->andWhere("s.statut = 'PREVUE'")
            ->andWhere('NOT EXISTS (SELECT 1 FROM '.Presence::class.' p WHERE p.seance = s)')
            ->setParameter('categorie', $this->categorie($categorie))
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
    }

    /** @return list<Joueur> */
    private function joueursDe(string $categorie): array
    {
        return array_map(
            static fn (InscriptionSaison $i) => $i->getJoueur(),
            $this->em->getRepository(InscriptionSaison::class)->findBy(['categorie' => $this->categorie($categorie)], ['id' => 'ASC']),
        );
    }
}
