<?php

namespace App\Command;

use App\Import\ImportLicences;
use App\Import\LecteurListeLicences;
use App\Service\SaisonCourante;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Importe l'export PDF « Liste licences » de Footclubs dans la saison en cours.
 *
 * Simulation (rien n'est enregistré) :
 *   docker compose exec -T php bin/console app:importer-licences - < "LICENCES U13.pdf"
 * Import réel :
 *   docker compose exec -T php bin/console app:importer-licences - --confirmer < "LICENCES U13.pdf"
 */
#[AsCommand(name: 'app:importer-licences', description: 'Importe les joueurs depuis l\'export PDF « Liste licences » de Footclubs')]
final class ImporterLicencesCommand
{
    public function __construct(
        private readonly LecteurListeLicences $lecteur,
        private readonly ImportLicences $import,
        private readonly SaisonCourante $saisonCourante,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Fichier PDF, ou « - » pour le lire sur l\'entrée standard')] string $fichier,
        #[Option('Enregistre réellement (sans cette option : simulation)')] bool $confirmer = false,
    ): int {
        $saison = $this->saisonCourante->get();
        if (!$saison) {
            $io->error('Aucune saison en cours : activez d\'abord une saison dans l\'administration.');

            return Command::FAILURE;
        }

        $contenu = '-' === $fichier ? stream_get_contents(\STDIN) : @file_get_contents($fichier);
        if (!$contenu) {
            $io->error('Impossible de lire le fichier.');

            return Command::FAILURE;
        }

        $licences = $this->lecteur->lirePdf($contenu);
        if (!$licences) {
            $io->error('Aucune licence trouvée : est-ce bien l\'export « Liste licences » de Footclubs ?');

            return Command::FAILURE;
        }

        $rapport = $this->import->importer($licences, $saison, $confirmer);

        $io->table(
            ['Nom', 'Prénom', 'Naissance', 'Licence', 'Catégorie', 'Résultat'],
            array_map(static fn (array $l) => [
                $l['licence']->nom,
                $l['licence']->prenom,
                $l['licence']->dateNaissance->format('d/m/Y'),
                $l['licence']->numeroLicence,
                $l['categorie'] ?? '—',
                $l['resultat'].($l['detail'] ? ' ('.$l['detail'].')' : ''),
            ], $rapport),
        );

        $compte = array_count_values(array_column($rapport, 'resultat'));
        $resume = implode(', ', array_map(static fn ($r, $n) => $n.' '.$r, array_keys($compte), $compte));
        $io->writeln(\sprintf('%d licence(s) lue(s), saison %s : %s.', \count($rapport), $saison->getLibelle(), $resume));

        if ($confirmer) {
            $io->success('Import enregistré.');
        } else {
            $io->note('Simulation : rien n\'a été enregistré. Relancez avec --confirmer pour importer.');
        }

        return Command::SUCCESS;
    }
}
