<?php

namespace App\Tests\Entity;

use App\Entity\Categorie;
use App\Entity\Equipe;
use App\Entity\InscriptionSaison;
use App\Entity\Joueur;
use App\Entity\Saison;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class InscriptionSaisonTest extends KernelTestCase
{
    public function testLEquipeDoitAppartenirALaCategorie(): void
    {
        $saison = (new Saison())->setLibelle('2030-2031');
        $u13 = (new Categorie())->setSaison($saison)->setNom('U13');
        $u14 = (new Categorie())->setSaison($saison)->setNom('U14');
        $u14->addEquipe($equipeU14 = (new Equipe())->setNom('A'));

        $inscription = (new InscriptionSaison($this->joueur(), $saison))
            ->setCategorie($u13)
            ->setEquipeHabituelle($equipeU14);

        $messages = $this->messages($inscription);
        self::assertContains('L\'équipe U14A n\'appartient pas à la catégorie choisie.', $messages);
    }

    public function testLaCategorieDoitEtreDeLaSaison(): void
    {
        $saison = (new Saison())->setLibelle('2030-2031');
        $autre = (new Saison())->setLibelle('2029-2030');
        $categorie = (new Categorie())->setSaison($autre)->setNom('U13');

        $inscription = (new InscriptionSaison($this->joueur(), $saison))->setCategorie($categorie);

        self::assertContains('Cette catégorie n\'appartient pas à la saison 2030-2031.', $this->messages($inscription));
    }

    public function testNormalisationDesNoms(): void
    {
        $joueur = $this->joueur();
        self::assertSame('Jean-Marc', $joueur->getPrenom());
        self::assertSame('DA SILVA', $joueur->getNom());
        self::assertSame('Jean-Marc D.', $joueur->getPrenomInitiale());
    }

    public function testAnneesDeNaissanceSaisiesEnTexte(): void
    {
        $categorie = (new Categorie())->setAnneesNaissanceTexte('2015; 2014 ,2014');
        self::assertSame([2014, 2015], $categorie->getAnneesNaissance());
        self::assertSame('2014, 2015', $categorie->getAnneesNaissanceTexte());
    }

    private function joueur(): Joueur
    {
        return (new Joueur())
            ->setPrenom('jean-marc')
            ->setNom('da Silva')
            ->setDateNaissance(new \DateTimeImmutable('2014-05-01'));
    }

    /** @return list<string> */
    private function messages(object $objet): array
    {
        $violations = self::getContainer()->get(ValidatorInterface::class)->validate($objet);

        return array_map(static fn ($v) => $v->getMessage(), iterator_to_array($violations));
    }
}
