<?php

namespace App\Tests\Import;

use App\Entity\Joueur;
use App\Entity\Saison;
use App\Import\ImportLicences;
use App\Import\LecteurListeLicences;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Export Footclubs « Liste licences » (texte issu de pdftotext -layout), avec des noms fictifs.
 */
final class ImportLicencesTest extends KernelTestCase
{
    private const string EXPORT = <<<'TXT'
        GRETZ TOURNAN SP.C. - 514814                                         Liste licences matchs *
             Photo         Nom Prénom                       Date Nais.     Nat.       Licence    Sous-Catégorie           Date Enreg. Etat

                           DURAND MARTIN Paul Louis        19/05/2014       F       9600000001 Libre / U13 (- 13 ans)    17/09/2026 Validée

                           Club : 514814 - GRETZ TOURNAN
                           SP.C.
                                BOB Léo                      03/04/2014         F    9600000002 Libre / U13 (- 13 ans)   21/09/2026 Validée
                                MUTATION HORS PERIODE jusqu'au 21/09/2027
                                Club : 514814 - GRETZ
                                                            Dernier club quitté : 2025 F. C. EXEMPLE
                           TRES LONG NOM DE FAMILLE
                                                            02/09/2014      F       9600000003 Libre / U13 (- 13 ans)    21/09/2026 Validée
                           Anaïs
                           Club : 514814 - GRETZ TOURNAN
                           PETIT Hugo                      01/01/2016      MLI 9600000004 Libre / U11 (- 11 ans)         13/09/2026 Validée
                           ATTENTE Tom                     01/02/2014       F       9600000005 Libre / U13 (- 13 ans)    13/09/2026 En_attente
        Généré le 9/10/2026 à 22:15:37 par Quelqu'un                                                PAGE 1 DE 5
        TXT;

    public function testLectureDeLExport(): void
    {
        $licences = (new LecteurListeLicences())->lireTexte(self::EXPORT);

        self::assertCount(5, $licences);
        self::assertSame(['DURAND MARTIN', 'Paul Louis', '2014-05-19', '9600000001'], [$licences[0]->nom, $licences[0]->prenom, $licences[0]->dateNaissance->format('Y-m-d'), $licences[0]->numeroLicence]);
        self::assertSame(['BOB', 'Léo'], [$licences[1]->nom, $licences[1]->prenom]);
        self::assertSame(['TRES LONG NOM DE FAMILLE', 'Anaïs'], [$licences[2]->nom, $licences[2]->prenom], 'nom au-dessus, prénom au-dessous');
        self::assertSame('Libre / U11 (- 11 ans)', $licences[3]->sousCategorie);
        self::assertFalse($licences[4]->isValidee());
    }

    public function testImportPuisReimport(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $import = self::getContainer()->get(ImportLicences::class);
        $saison = $em->getRepository(Saison::class)->findOneBy(['active' => true]);
        $licences = (new LecteurListeLicences())->lireTexte(self::EXPORT);

        // Simulation : rien n'est enregistré
        $rapport = $import->importer($licences, $saison, false);
        self::assertSame([ImportLicences::CREE, ImportLicences::CREE, ImportLicences::CREE, ImportLicences::CREE, ImportLicences::IGNORE], array_column($rapport, 'resultat'));
        self::assertNull($em->getRepository(Joueur::class)->findOneBy(['numeroLicence' => '9600000001']));

        $import->importer($licences, $saison, true);
        $em->clear();
        $saison = $em->getRepository(Saison::class)->findOneBy(['active' => true]);
        $paul = $em->getRepository(Joueur::class)->findOneBy(['numeroLicence' => '9600000001']);
        self::assertSame('Paul Louis DURAND MARTIN', $paul->getNomComplet());
        self::assertSame('U13', $paul->getInscription($saison)->getCategorie()->getNom());
        $hugo = $em->getRepository(Joueur::class)->findOneBy(['numeroLicence' => '9600000004']);
        self::assertSame('U11', $hugo->getInscription($saison)->getCategorie()->getNom());

        // Réimport : rien ne change, pas de doublon
        $rapport = $import->importer($licences, $saison, true);
        self::assertSame(ImportLicences::INCHANGE, $rapport[0]['resultat']);
        self::assertCount(1, $em->getRepository(Joueur::class)->findBy(['numeroLicence' => '9600000001']));
    }

    public function testUnJoueurDejaSaisiALaMainEstRetrouveEtGardeSonEquipe(): void
    {
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $saison = $em->getRepository(Saison::class)->findOneBy(['active' => true]);
        $existant = $em->getRepository(Joueur::class)->createQueryBuilder('j')
            ->join('j.inscriptions', 'i')
            ->where('i.saison = :saison')
            ->andWhere('i.equipeHabituelle IS NOT NULL')
            ->setParameter('saison', $saison)
            ->setMaxResults(1)
            ->getQuery()
            ->getSingleResult();
        $equipe = $existant->getInscription($saison)->getEquipeHabituelle()->getLibelle();
        $texte = \sprintf(
            '%s %s   %s   F   9600000099 Libre / U13 (- 13 ans)   13/09/2026 Validée',
            $existant->getNom(),
            $existant->getPrenom(),
            $existant->getDateNaissance()->format('d/m/Y'),
        );

        $rapport = self::getContainer()->get(ImportLicences::class)->importer((new LecteurListeLicences())->lireTexte($texte), $saison, true);

        self::assertSame(ImportLicences::MIS_A_JOUR, $rapport[0]['resultat'], 'numéro de licence ajouté');
        $em->clear();
        $joueur = $em->find(Joueur::class, $existant->getId());
        self::assertSame('9600000099', $joueur->getNumeroLicence());
        self::assertSame($equipe, $joueur->getInscription($em->find(Saison::class, $saison->getId()))->getEquipeHabituelle()->getLibelle());
    }
}
