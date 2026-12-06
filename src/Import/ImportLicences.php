<?php

namespace App\Import;

use App\Entity\Categorie;
use App\Entity\InscriptionSaison;
use App\Entity\Joueur;
use App\Entity\Saison;
use App\Repository\CategorieRepository;
use App\Repository\JoueurRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Crée ou met à jour les joueurs à partir des licences Footclubs, et les inscrit pour la saison
 * dans la catégorie correspondant à leur année de naissance.
 *
 * - Un joueur existant est reconnu par son numéro de licence, sinon par nom + prénom + date de naissance.
 * - Un joueur déjà inscrit cette saison garde son inscription (catégorie et équipe choisies par les coachs).
 * - Les photos ne sont pas importées : elles dépendent du consentement des parents.
 */
final class ImportLicences
{
    public const string CREE = 'créé';
    public const string MIS_A_JOUR = 'mis à jour';
    public const string INSCRIT = 'inscrit';
    public const string INCHANGE = 'inchangé';
    public const string IGNORE = 'ignoré';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly JoueurRepository $joueurs,
        private readonly CategorieRepository $categories,
    ) {
    }

    /**
     * @param list<LicenceFootclubs> $licences
     *
     * @return list<array{licence: LicenceFootclubs, resultat: string, categorie: ?string, detail: ?string}>
     */
    public function importer(array $licences, Saison $saison, bool $enregistrer): array
    {
        $categories = $this->categories->findBySaison($saison);
        $rapport = [];

        foreach ($licences as $licence) {
            $categorie = $this->categoriePour($categories, (int) $licence->dateNaissance->format('Y'));
            if (!$licence->isValidee()) {
                $rapport[] = $this->ligne($licence, self::IGNORE, $categorie, 'licence « '.$licence->etat.' »');
                continue;
            }

            $existant = $this->trouver($licence);
            // Valeurs normalisées (majuscules, casse du prénom) telles qu'elles seraient enregistrées
            $importe = (new Joueur())
                ->setNom($licence->nom)
                ->setPrenom($licence->prenom)
                ->setDateNaissance($licence->dateNaissance)
                ->setNumeroLicence($licence->numeroLicence);
            $modifie = null !== $existant && $this->empreinte($existant) !== $this->empreinte($importe);

            $inscription = $existant?->getInscription($saison);
            $detail = null;
            $aInscrire = false;
            if ($inscription) {
                if ($categorie && $inscription->getCategorie() !== $categorie) {
                    $detail = 'déjà inscrit en '.$inscription->getCategorie()->getNom().', conservé';
                }
            } elseif ($categorie) {
                $aInscrire = true;
            } else {
                $detail = 'aucune catégorie pour l\'année '.$licence->dateNaissance->format('Y');
            }

            $resultat = match (true) {
                null === $existant => self::CREE,
                $modifie => self::MIS_A_JOUR,
                $aInscrire => self::INSCRIT,
                default => self::INCHANGE,
            };

            // En simulation, aucune entité n'est modifiée
            if ($enregistrer) {
                $joueur = $existant ?? $importe;
                $joueur->setNom($licence->nom)
                    ->setPrenom($licence->prenom)
                    ->setDateNaissance($licence->dateNaissance)
                    ->setNumeroLicence($licence->numeroLicence)
                    ->setActif(true);
                if ($aInscrire) {
                    (new InscriptionSaison($joueur, $saison))->setCategorie($categorie);
                }
                $this->em->persist($joueur);
            }

            $rapport[] = $this->ligne($licence, $resultat, $inscription?->getCategorie() ?? $categorie, $detail);
        }

        if ($enregistrer) {
            $this->em->flush();
        }

        return $rapport;
    }

    /** @return array{string, string, ?string, ?string} */
    private function empreinte(Joueur $joueur): array
    {
        return [$joueur->getNom(), $joueur->getPrenom(), $joueur->getDateNaissance()?->format('Y-m-d'), $joueur->getNumeroLicence()];
    }

    private function trouver(LicenceFootclubs $licence): ?Joueur
    {
        return $this->joueurs->findOneBy(['numeroLicence' => $licence->numeroLicence])
            ?? $this->joueurs->findOneBy([
                'nom' => (new Joueur())->setNom($licence->nom)->getNom(),
                'prenom' => (new Joueur())->setPrenom($licence->prenom)->getPrenom(),
                'dateNaissance' => $licence->dateNaissance,
            ]);
    }

    /** @param list<Categorie> $categories */
    private function categoriePour(array $categories, int $annee): ?Categorie
    {
        foreach ($categories as $categorie) {
            if (\in_array($annee, $categorie->getAnneesNaissance(), true)) {
                return $categorie;
            }
        }

        return null;
    }

    /** @return array{licence: LicenceFootclubs, resultat: string, categorie: ?string, detail: ?string} */
    private function ligne(LicenceFootclubs $licence, string $resultat, ?Categorie $categorie, ?string $detail): array
    {
        return ['licence' => $licence, 'resultat' => $resultat, 'categorie' => $categorie?->getNom(), 'detail' => $detail];
    }
}
