<?php

namespace App\Service;

use App\Entity\Joueur;
use App\Entity\Presence;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\MotifAbsence;
use App\Enum\StatutPresence;
use App\Repository\InscriptionSaisonRepository;

/**
 * Feuille de présence d'une séance : tous les joueurs de la catégorie, triés par prénom,
 * plus les joueurs d'autres catégories ajoutés à la séance (« invités »).
 */
final class FeuillePresence
{
    public function __construct(private readonly InscriptionSaisonRepository $inscriptions)
    {
    }

    /**
     * @return list<array{joueur: Joueur, presence: ?Presence, statut: StatutPresence, invite: bool, equipe: ?string}>
     */
    public function lignes(Seance $seance): array
    {
        $lignes = [];
        foreach ($this->inscriptions->findParCategorie($seance->getCategorie()) as $inscription) {
            $joueur = $inscription->getJoueur();
            $lignes[$joueur->getId()] = $this->ligne($seance, $joueur, false, $inscription->getEquipeHabituelle()?->getLibelle());
        }

        foreach ($seance->getPresences() as $presence) {
            $joueur = $presence->getJoueur();
            $lignes[$joueur->getId()] ??= $this->ligne($seance, $joueur, true, null);
        }

        usort($lignes, static fn (array $a, array $b) => [$a['joueur']->getPrenom(), $a['joueur']->getNom()] <=> [$b['joueur']->getPrenom(), $b['joueur']->getNom()]);

        return $lignes;
    }

    /**
     * Enregistre la saisie. Les joueurs absents du formulaire sont considérés présents (statut par défaut).
     *
     * @param array<int|string, array{statut?: string, motif?: string}> $saisie indexé par identifiant de joueur
     */
    public function enregistrer(Seance $seance, array $saisie, Utilisateur $par): void
    {
        foreach ($this->lignes($seance) as $ligne) {
            $joueur = $ligne['joueur'];
            $valeurs = $saisie[$joueur->getId()] ?? [];
            $statut = StatutPresence::tryFrom((string) ($valeurs['statut'] ?? '')) ?? StatutPresence::PRESENT;
            $motif = MotifAbsence::tryFrom((string) ($valeurs['motif'] ?? ''));

            $presence = $ligne['presence'] ?? new Presence($joueur);
            $presence->saisir($statut, $motif, $par);
            $seance->addPresence($presence);
        }
    }

    /** Ajoute un joueur d'une autre catégorie à la séance (présent par défaut). */
    public function inviter(Seance $seance, Joueur $joueur, Utilisateur $par): void
    {
        if (!$seance->getPresence($joueur)) {
            $seance->addPresence((new Presence($joueur))->saisir(StatutPresence::PRESENT, null, $par));
        }
    }

    /** @return array{presents: int, absents: int, justifies: int} */
    public function bilan(Seance $seance): array
    {
        $bilan = ['presents' => 0, 'absents' => 0, 'justifies' => 0];
        foreach ($seance->getPresences() as $presence) {
            ++$bilan[match ($presence->getStatut()) {
                StatutPresence::PRESENT => 'presents',
                StatutPresence::ABSENT => 'absents',
                StatutPresence::JUSTIFIE => 'justifies',
            }];
        }

        return $bilan;
    }

    /**
     * @return array{joueur: Joueur, presence: ?Presence, statut: StatutPresence, invite: bool, equipe: ?string}
     */
    private function ligne(Seance $seance, Joueur $joueur, bool $invite, ?string $equipe): array
    {
        $presence = $seance->getPresence($joueur);

        return [
            'joueur' => $joueur,
            'presence' => $presence,
            'statut' => $presence?->getStatut() ?? StatutPresence::PRESENT,
            'invite' => $invite,
            'equipe' => $equipe,
        ];
    }
}
