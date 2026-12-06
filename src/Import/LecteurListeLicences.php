<?php

namespace App\Import;

use Symfony\Component\Process\Process;

/**
 * Lit l'export PDF « Liste licences » de Footclubs (pdftotext, paquet poppler-utils).
 *
 * Chaque licence tient sur une ligne : « NOM Prénom  JJ/MM/AAAA  Nat.  Licence  Sous-catégorie  JJ/MM/AAAA  État ».
 * Quand le nom est trop long, Footclubs le place sur la ligne du dessus et le prénom sur celle du dessous.
 * Dans « NOM Prénom », les mots en majuscules forment le nom, les suivants le prénom.
 */
final class LecteurListeLicences
{
    private const string LIGNE = '~^(?<nom>.*?)\s*(?<naissance>\d{2}/\d{2}/\d{4})\s+(?<nat>\S{1,4})\s+(?<licence>\d{6,12})\s+(?<categorie>.+?)\s+\d{2}/\d{2}/\d{4}\s+(?<etat>\S+)\s*$~u';

    /** @return list<LicenceFootclubs> */
    public function lirePdf(string $contenuPdf): array
    {
        $process = new Process(['pdftotext', '-layout', '-enc', 'UTF-8', '-', '-']);
        $process->setInput($contenuPdf);
        $process->mustRun();

        return $this->lireTexte($process->getOutput());
    }

    /** @return list<LicenceFootclubs> */
    public function lireTexte(string $texte): array
    {
        $lignes = array_map('trim', preg_split('/\R/u', $texte) ?: []);
        $licences = [];

        foreach ($lignes as $i => $ligne) {
            if (!preg_match(self::LIGNE, $ligne, $m)) {
                continue;
            }

            $nomPrenom = $m['nom'];
            if ('' === $nomPrenom) {
                // Nom sur la ligne précédente, prénom sur la suivante
                $nomPrenom = trim(($this->voisine($lignes, $i, -1) ?? '').' '.($this->voisine($lignes, $i, 1) ?? ''));
            }

            [$nom, $prenom] = $this->separer($nomPrenom);
            $naissance = \DateTimeImmutable::createFromFormat('!d/m/Y', $m['naissance']);
            if ('' === $nom || '' === $prenom || false === $naissance) {
                continue;
            }

            $licences[] = new LicenceFootclubs($nom, $prenom, $naissance, $m['licence'], trim($m['categorie']), $m['etat']);
        }

        return $licences;
    }

    /** @return array{string, string} [nom, prénom] */
    private function separer(string $nomPrenom): array
    {
        $nom = [];
        $prenom = [];
        foreach (preg_split('/\s+/u', trim($nomPrenom), -1, \PREG_SPLIT_NO_EMPTY) ?: [] as $mot) {
            $majuscules = $mot === mb_strtoupper($mot) && preg_match('/\p{L}/u', $mot);
            if ($majuscules && [] === $prenom) {
                $nom[] = $mot;
            } else {
                $prenom[] = $mot;
            }
        }

        return [implode(' ', $nom), implode(' ', $prenom)];
    }

    /** Ligne non vide voisine, si elle n'est pas elle-même une ligne de licence ni une mention Footclubs. */
    private function voisine(array $lignes, int $index, int $sens): ?string
    {
        $ligne = $lignes[$index + $sens] ?? '';
        if ('' === $ligne || preg_match(self::LIGNE, $ligne) || preg_match('/^(Club|MUTATION|PRATIQUE|Dernier)/u', $ligne)) {
            return null;
        }

        return $ligne;
    }
}
