<?php

namespace App\Tests\Controller;

use App\Entity\AffectationCoach;
use App\Entity\Categorie;
use App\Entity\InscriptionSaison;
use App\Entity\Joueur;
use App\Entity\Saison;
use App\Entity\Utilisateur;
use App\Twig\Components\RechercheJoueurs;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;

/**
 * S'appuie sur les données de démonstration (AppFixtures), chargées dans la base de test.
 */
final class ReferentielTest extends WebTestCase
{
    use InteractsWithLiveComponents;

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testLeCoachVoitSesCategoriesSurLAccueil(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.grille', 'U13');
        self::assertSelectorTextNotContains('.grille', 'U14');
    }

    public function testLAdminVoitToutesLesCategories(): void
    {
        $this->connecter('admin@scgt.test');
        $crawler = $this->client->request('GET', '/');

        self::assertCount(4, $crawler->filter('a.tuile[href^="/categories/"]'));
    }

    public function testUnAdminCoachVoitSesCategoriesPuisToutLeClubSurDemande(): void
    {
        $admin = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'admin@scgt.test']);
        $admin->addAffectation((new AffectationCoach())->setCategorie($this->categorie('U13')));
        $this->em->flush();
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/');
        self::assertCount(1, $crawler->filter('a.tuile[href^="/categories/"]'), 'par défaut : ses catégories');
        self::assertSelectorTextContains('.bascule-vue [aria-current]', 'Mes catégories');

        $crawler = $this->client->request('GET', '/?vue=club');
        self::assertCount(4, $crawler->filter('a.tuile[href^="/categories/"]'));

        $crawler = $this->client->request('GET', '/seances');
        $categories = array_unique($crawler->filter('.ligne-seance__infos strong')->each(static fn ($n) => $n->text()));
        self::assertSame(['U13'], array_values($categories));

        $crawler = $this->client->request('GET', '/seances?vue=club');
        self::assertGreaterThan(1, \count(array_unique($crawler->filter('.ligne-seance__infos strong')->each(static fn ($n) => $n->text()))));
    }

    public function testLaPageCategoriesMontreLesMiennesPuisLesAutres(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $crawler = $this->client->request('GET', '/categories');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('nav a[href="/categories"][aria-current="page"]');
        self::assertCount(1, $crawler->filter('.carte-categorie'));
        self::assertSelectorTextContains('.carte-categorie', 'U14');
        self::assertCount(1, $crawler->filter('.carte-categorie a[href$="/planning"]'));
        self::assertCount(3, $crawler->filter('.grille a.tuile'), 'U11, U12, U13 en consultation');
    }

    public function testUnCoachNePeutPasAfficherToutLeClub(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $crawler = $this->client->request('GET', '/?vue=club');

        self::assertCount(1, $crawler->filter('a.tuile[href^="/categories/"]'));
        self::assertSelectorNotExists('.bascule-vue');
    }

    public function testLEffectifDUneCategorieEstTrieParPrenom(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $crawler = $this->client->request('GET', '/categories/'.$this->categorie('U13')->getId());

        self::assertResponseIsSuccessful();
        $prenoms = $crawler->filter('.ligne-joueur__nom strong')->each(static fn ($n) => $n->text());
        self::assertCount(24, $prenoms);
        $tries = $prenoms;
        sort($tries, \SORT_LOCALE_STRING);
        self::assertSame($tries, $prenoms);
    }

    public function testLaRechercheParEquipeCouvreToutLeClub(): void
    {
        $this->connecter('coach.u11@scgt.test');
        $recherche = $this->createLiveComponent(RechercheJoueurs::class, client: $this->client)->set('q', 'u13b');

        $equipes = $recherche->render()->crawler()->filter('.ligne-joueur .pastille')->each(static fn ($n) => $n->text());
        self::assertCount(12, $equipes);
        self::assertSame(['U13B'], array_values(array_unique($equipes)));
    }

    public function testLaRechercheParNomIgnoreLaCasseEtExclutLesJoueursInactifs(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $joueur = $this->em->getRepository(Joueur::class)->findOneBy(['actif' => true]);

        $html = (string) $this->createLiveComponent(RechercheJoueurs::class, client: $this->client)
            ->set('q', mb_strtolower($joueur->getNom()))
            ->render();
        self::assertStringContainsString($joueur->getPrenom(), $html);

        $html = (string) $this->createLiveComponent(RechercheJoueurs::class, client: $this->client)->set('q', 'Parti')->render();
        self::assertStringContainsString('Aucun joueur ne correspond', $html);
    }

    public function testUnCoachAjouteUnJoueurDansSaCategorie(): void
    {
        $this->connecter('adjoint.u13@scgt.test');
        $u13 = $this->categorie('U13');
        $equipeB = $u13->getEquipes()->filter(static fn ($e) => 'B' === $e->getNom())->first();

        $this->client->request('GET', '/joueurs/nouveau?categorie='.$u13->getId());
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Enregistrer', [
            'inscription_joueur[joueur][prenom]' => 'zinédine',
            'inscription_joueur[joueur][nom]' => 'Testeur',
            'inscription_joueur[joueur][dateNaissance]' => '2014-06-23',
            'inscription_joueur[joueur][poste]' => 'MILIEU',
            'inscription_joueur[categorie]' => $u13->getId(),
            'inscription_joueur[equipeHabituelle]' => $equipeB->getId(),
        ]);

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Zinédine TESTEUR');
        self::assertSelectorTextContains('.infos', 'U13B');
    }

    public function testUnDoublonEstSignale(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $existant = $this->premiereInscription('U13')->getJoueur();

        $this->client->request('GET', '/joueurs/nouveau');
        $this->client->submitForm('Enregistrer', [
            'inscription_joueur[joueur][prenom]' => $existant->getPrenom(),
            'inscription_joueur[joueur][nom]' => $existant->getNom(),
            'inscription_joueur[joueur][dateNaissance]' => $existant->getDateNaissance()->format('Y-m-d'),
            'inscription_joueur[categorie]' => $this->categorie('U13')->getId(),
        ]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.champ__erreur', 'Ce joueur existe déjà');
    }

    public function testUnCoachNePeutPasModifierUnJoueurDUneAutreCategorie(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $joueurU14 = $this->premiereInscription('U14')->getJoueur();

        $this->client->request('GET', '/joueurs/'.$joueurU14->getId());
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('a[href$="/modifier"]');

        $this->client->request('GET', '/joueurs/'.$joueurU14->getId().'/modifier');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/joueurs/nouveau?categorie='.$this->categorie('U14')->getId());
        self::assertResponseStatusCodeSame(403);
    }

    public function testUnCoachNePeutPasInscrireUnJoueurDansUneCategorieQuIlNeGerePas(): void
    {
        $this->connecter('coach.u13@scgt.test');
        $this->client->request('GET', '/joueurs/nouveau');

        // La catégorie U14 n'est même pas proposée : la soumettre est refusé par le formulaire
        $crawler = $this->client->getCrawler();
        $options = $crawler->filter('#inscription_joueur_categorie option')->each(static fn ($n) => $n->text());
        self::assertSame(['Choisir…', 'U13'], $options);
    }

    public function testActiverUneSaisonDesactiveLesAutres(): void
    {
        $this->connecter('admin@scgt.test');
        $precedente = $this->em->getRepository(Saison::class)->findOneBy(['libelle' => '2025-2026']);

        $crawler = $this->client->request('GET', '/admin/saison/'.$precedente->getId().'/edit');
        $formulaire = $crawler->filter('form[name="Saison"]')->form();
        $formulaire['Saison[active]']->tick();
        $this->client->submit($formulaire);
        self::assertResponseRedirects();

        $this->em->clear();
        $actives = $this->em->getRepository(Saison::class)->findBy(['active' => true]);
        self::assertCount(1, $actives);
        self::assertSame('2025-2026', $actives[0]->getLibelle());
    }

    public function testLAdminGereLesInscriptionsDepuisLaFicheJoueur(): void
    {
        $this->connecter('admin@scgt.test');
        $inscription = $this->premiereInscription('U11'); // nés en 2016 : pas inscrits la saison dernière
        $joueur = $inscription->getJoueur();
        self::assertCount(1, $joueur->getInscriptions());
        $precedente = $this->em->getRepository(Saison::class)->findOneBy(['libelle' => '2025-2026']);
        $categoriePrecedente = $this->em->getRepository(Categorie::class)->findOneBy(['saison' => $precedente, 'nom' => 'U11']);

        // Ajout d'une ligne pour la saison précédente
        $crawler = $this->client->request('GET', '/admin/joueur/'.$joueur->getId().'/edit');
        self::assertResponseIsSuccessful();
        $formulaire = $crawler->filter('form[name="Joueur"]')->form();
        $valeurs = $formulaire->getPhpValues();
        $valeurs['Joueur']['inscriptions'][1] = ['saison' => $precedente->getId(), 'categorie' => $categoriePrecedente->getId(), 'equipeHabituelle' => ''];
        $this->client->request('POST', $formulaire->getUri(), $valeurs);
        self::assertResponseRedirects();

        $this->em->clear();
        $joueur = $this->em->getRepository(Joueur::class)->find($joueur->getId());
        self::assertCount(2, $joueur->getInscriptions());
        self::assertStringContainsString('2025-2026 U11', $joueur->getInscriptionsResume());

        // Deux lignes pour la même saison : refusé
        $crawler = $this->client->request('GET', '/admin/joueur/'.$joueur->getId().'/edit');
        $formulaire = $crawler->filter('form[name="Joueur"]')->form();
        $valeurs = $formulaire->getPhpValues();
        $valeurs['Joueur']['inscriptions'][2] = ['saison' => $precedente->getId(), 'categorie' => $categoriePrecedente->getId(), 'equipeHabituelle' => ''];
        $this->client->request('POST', $formulaire->getUri(), $valeurs);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('déjà inscrit pour la saison 2025-2026', $this->client->getResponse()->getContent());
    }

    public function testRepartitionRapideDansLesEquipes(): void
    {
        $this->connecter('adjoint.u13@scgt.test');
        $u13 = $this->categorie('U13');
        [$equipeA, $equipeB] = $u13->getEquipes()->toArray();
        $u14 = $this->categorie('U14');
        $inscriptions = $this->em->getRepository(InscriptionSaison::class)->findBy(['categorie' => $u13], ['id' => 'ASC']);
        $equipeAvant = $inscriptions[2]->getEquipeHabituelle()?->getId();

        $crawler = $this->client->request('GET', '/categories/'.$u13->getId().'/equipes');
        self::assertResponseIsSuccessful();
        self::assertCount(24, $crawler->filter('.presence'));

        $formulaire = $crawler->filter('form[data-controller="repartition"]')->form();
        $formulaire['equipes['.$inscriptions[0]->getId().']']->select((string) $equipeB->getId());
        $formulaire['equipes['.$inscriptions[1]->getId().']']->select('');
        $valeurs = $formulaire->getPhpValues();
        $valeurs['equipes'][$inscriptions[2]->getId()] = (string) $u14->getEquipes()->first()->getId(); // équipe d'une autre catégorie
        $this->client->request('POST', $formulaire->getUri(), $valeurs);
        self::assertResponseRedirects('/categories/'.$u13->getId());

        $this->em->clear();
        $relire = fn (InscriptionSaison $i) => $this->em->find(InscriptionSaison::class, $i->getId())->getEquipeHabituelle()?->getId();
        self::assertSame($equipeB->getId(), $relire($inscriptions[0]));
        self::assertNull($relire($inscriptions[1]));
        self::assertSame($equipeAvant, $relire($inscriptions[2]), 'une équipe d\'une autre catégorie est ignorée');
    }

    public function testLaRepartitionEstReserveeAuxCoachsDeLaCategorie(): void
    {
        $this->connecter('coach.u14@scgt.test');
        $this->client->request('GET', '/categories/'.$this->categorie('U13')->getId().'/equipes');

        self::assertResponseStatusCodeSame(403);
    }

    private function connecter(string $email): Utilisateur
    {
        $utilisateur = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => $email]);
        $this->client->loginUser($utilisateur);

        return $utilisateur;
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

    private function premiereInscription(string $categorie): InscriptionSaison
    {
        return $this->em->getRepository(InscriptionSaison::class)->findOneBy(['categorie' => $this->categorie($categorie)]);
    }
}
