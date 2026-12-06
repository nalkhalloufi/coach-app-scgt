<?php

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class ConnexionTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->createQuery('DELETE FROM '.Utilisateur::class)->execute();
    }

    public function testUnVisiteurEstRedirigeVersLaConnexion(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseRedirects('/connexion');
    }

    public function testUnCoachSeConnecteEtArriveSurLAccueil(): void
    {
        $this->creerUtilisateur('coach@scgt.test');

        $this->client->request('GET', '/connexion');
        self::assertResponseIsSuccessful();

        $this->client->submitForm('Se connecter', ['email' => 'Coach@SCGT.test', 'password' => 'motdepasse123']);
        self::assertResponseRedirects('/');

        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Bonjour Karim');
        self::assertSelectorNotExists('a[href="/admin"]');
    }

    public function testUnMauvaisMotDePasseEstRefuse(): void
    {
        $this->creerUtilisateur('coach@scgt.test');

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['email' => 'coach@scgt.test', 'password' => 'faux']);
        $this->client->followRedirect();

        self::assertSelectorExists('.alerte--erreur');
    }

    public function testUnCompteDesactiveNePeutPasSeConnecter(): void
    {
        $this->creerUtilisateur('ancien@scgt.test', actif: false);

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['email' => 'ancien@scgt.test', 'password' => 'motdepasse123']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.alerte--erreur', 'Ce compte est désactivé');
    }

    public function testDesactiverUnCompteFermeSaSessionEnCours(): void
    {
        $this->creerUtilisateur('coach@scgt.test');
        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['email' => 'coach@scgt.test', 'password' => 'motdepasse123']);
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $this->em->createQuery('UPDATE '.Utilisateur::class.' u SET u.actif = false')->execute();

        $this->client->request('GET', '/');
        self::assertResponseRedirects('/connexion');
    }

    public function testUnCoachNAccedePasALAdministration(): void
    {
        $this->client->loginUser($this->creerUtilisateur('coach@scgt.test'));
        $this->client->request('GET', '/admin');

        self::assertResponseStatusCodeSame(403);
    }

    public function testUnAdminAccedeALAdministration(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@scgt.test', admin: true));
        $this->client->request('GET', '/admin');
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Coachs et admins');
    }

    public function testUnAdminCreeUnCompteCoachQuiPeutSeConnecter(): void
    {
        $this->client->loginUser($this->creerUtilisateur('admin@scgt.test', admin: true));
        $crawler = $this->client->request('GET', '/admin/utilisateur/new');
        self::assertResponseIsSuccessful();

        $formulaire = $crawler->filter('form[name="Utilisateur"]')->form([
            'Utilisateur[prenom]' => 'Julie',
            'Utilisateur[nom]' => 'Martin',
            'Utilisateur[email]' => 'julie@scgt.test',
            'Utilisateur[motDePasse][first]' => 'nouveaumdp1',
            'Utilisateur[motDePasse][second]' => 'nouveaumdp1',
        ]);
        $this->client->submit($formulaire);
        self::assertResponseRedirects();

        $this->em->clear();
        $julie = $this->em->getRepository(Utilisateur::class)->findOneBy(['email' => 'julie@scgt.test']);
        self::assertNotNull($julie);
        self::assertFalse($julie->isAdmin());
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($hasher->isPasswordValid($julie, 'nouveaumdp1'));
    }

    private function creerUtilisateur(string $email, bool $admin = false, bool $actif = true): Utilisateur
    {
        $utilisateur = (new Utilisateur())
            ->setEmail($email)
            ->setPrenom('Karim')
            ->setNom('Benali')
            ->setAdmin($admin)
            ->setActif($actif);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $utilisateur->setPassword($hasher->hashPassword($utilisateur, 'motdepasse123'));

        $this->em->persist($utilisateur);
        $this->em->flush();

        return $utilisateur;
    }
}
