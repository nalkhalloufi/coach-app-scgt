<?php

namespace App\Controller;

use App\Entity\Joueur;
use App\Entity\Seance;
use App\Entity\Utilisateur;
use App\Enum\MotifAbsence;
use App\Enum\StatutPresence;
use App\Repository\InscriptionSaisonRepository;
use App\Repository\SeanceRepository;
use App\Service\FeuillePresence;
use App\Service\SaisonCourante;
use App\Service\VueCoach;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/seances')]
final class SeanceController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FeuillePresence $feuille,
        private readonly ClockInterface $horloge,
    ) {
    }

    #[Route('', name: 'app_seances')]
    public function index(
        Request $request,
        VueCoach $vue,
        #[CurrentUser] Utilisateur $utilisateur,
        SaisonCourante $saisonCourante,
        SeanceRepository $seances,
    ): Response {
        $saison = $saisonCourante->get();
        if (!$saison) {
            return $this->render('saison/aucune.html.twig');
        }
        $maintenant = $this->horloge->now();
        $toutLeClub = $vue->toutLeClub($request, $utilisateur, $saison);

        $aCompleter = $seances->findACompleter($utilisateur, $saison, $maintenant, $toutLeClub);
        $aVenir = $seances->findAVenir($utilisateur, $saison, $maintenant, toutLeClub: $toutLeClub);

        // En tête : la séance en cours jusqu'à son heure de fin, sinon la prochaine. Pas répétée dans les listes.
        $prochaine = $seances->findProchaine($utilisateur, $saison, $maintenant, $toutLeClub);
        $sauf = static fn (array $liste) => array_values(array_filter($liste, static fn (Seance $s) => $s !== $prochaine));

        return $this->render('seance/index.html.twig', [
            'tout_le_club' => $toutLeClub,
            'prochaine' => $prochaine,
            'en_cours' => $prochaine?->isEnCours($maintenant) ?? false,
            'a_venir' => $sauf($aVenir),
            'a_completer' => $sauf($aCompleter),
            'saisies' => $sauf($seances->findSaisiesRecentes($utilisateur, $saison, toutLeClub: $toutLeClub)),
        ]);
    }

    /** Formulaire de présence (mobile). */
    #[Route('/{id}', name: 'app_seance', requirements: ['id' => '\d+'])]
    public function presences(Request $request, Seance $seance, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());

        if ($request->isMethod('POST')) {
            $this->verifierJeton($request, 'presences-'.$seance->getId());
            if ($seance->isAnnulee()) {
                throw $this->createAccessDeniedException('La séance est annulée.');
            }

            /** @var array<int|string, array{statut?: string, motif?: string}> $saisie */
            $saisie = $request->getPayload()->all('presences');
            $this->feuille->enregistrer($seance, $saisie, $utilisateur);
            $this->em->flush();

            $bilan = $this->feuille->bilan($seance);
            $this->addFlash('succes', \sprintf('Présences enregistrées : %d présent(s), %d absent(s), %d justifié(s).', $bilan['presents'], $bilan['absents'], $bilan['justifies']));

            return $this->redirectToRoute('app_seances', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('seance/presences.html.twig', [
            'seance' => $seance,
            'lignes' => $this->feuille->lignes($seance),
            'statuts' => StatutPresence::cases(),
            'motifs' => MotifAbsence::cases(),
            'a_venir' => $seance->getDebut() > $this->horloge->now(),
        ]);
    }

    #[Route('/{id}/annuler', name: 'app_seance_annuler', requirements: ['id' => '\d+'])]
    public function annuler(Request $request, Seance $seance): Response
    {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());

        if ($request->isMethod('POST')) {
            $this->verifierJeton($request, 'annuler-'.$seance->getId());
            $motif = trim($request->getPayload()->getString('motif'));
            if ('' !== $motif) {
                $seance->annuler($motif);
                $this->em->flush();
                $this->addFlash('succes', 'Séance annulée.');

                return $this->redirectToRoute('app_seances', status: Response::HTTP_SEE_OTHER);
            }
            $this->addFlash('erreur', 'Indiquez le motif de l\'annulation.');
        }

        return $this->render('seance/annuler.html.twig', ['seance' => $seance]);
    }

    #[Route('/{id}/retablir', name: 'app_seance_retablir', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function retablir(Request $request, Seance $seance): Response
    {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());
        $this->verifierJeton($request, 'retablir-'.$seance->getId());
        $seance->retablir();
        $this->em->flush();
        $this->addFlash('succes', 'Séance rétablie.');

        return $this->redirectToRoute('app_seance', ['id' => $seance->getId()], Response::HTTP_SEE_OTHER);
    }

    /** Une séance exceptionnelle sans présence saisie peut être supprimée (créée par erreur). */
    #[Route('/{id}/supprimer', name: 'app_seance_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimer(Request $request, Seance $seance): Response
    {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());
        $this->verifierJeton($request, 'supprimer-'.$seance->getId());
        if (!$seance->isExceptionnelle() || $seance->isSaisie()) {
            throw $this->createAccessDeniedException('Seules les séances exceptionnelles non saisies peuvent être supprimées.');
        }
        $this->em->remove($seance);
        $this->em->flush();
        $this->addFlash('succes', 'Séance supprimée.');

        return $this->redirectToRoute('app_seances', status: Response::HTTP_SEE_OTHER);
    }

    /** Recherche d'un joueur d'une autre catégorie à ajouter à la séance. */
    #[Route('/{id}/ajouter-joueur', name: 'app_seance_ajouter_joueur', requirements: ['id' => '\d+'])]
    public function ajouterJoueur(
        Seance $seance,
        InscriptionSaisonRepository $inscriptions,
        #[MapQueryParameter] string $q = '',
    ): Response {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());

        $resultats = '' === trim($q) ? [] : array_filter(
            $inscriptions->rechercher($seance->getCategorie()->getSaison(), texte: $q, limite: 30),
            static fn ($i) => $i->getCategorie() !== $seance->getCategorie() && !$seance->getPresence($i->getJoueur()),
        );

        return $this->render('seance/ajouter_joueur.html.twig', [
            'seance' => $seance,
            'q' => $q,
            'resultats' => $resultats,
        ]);
    }

    #[Route('/{id}/inviter/{joueur}', name: 'app_seance_inviter', requirements: ['id' => '\d+', 'joueur' => '\d+'], methods: ['POST'])]
    public function inviter(
        Request $request,
        Seance $seance,
        #[MapEntity(id: 'joueur')] Joueur $joueur,
        #[CurrentUser] Utilisateur $utilisateur,
    ): Response {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());
        $this->verifierJeton($request, 'inviter-'.$seance->getId());
        $this->feuille->inviter($seance, $joueur, $utilisateur);
        $this->em->flush();
        $this->addFlash('succes', $joueur->getNomComplet().' ajouté à la séance.');

        return $this->redirectToRoute('app_seance', ['id' => $seance->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/retirer/{joueur}', name: 'app_seance_retirer', requirements: ['id' => '\d+', 'joueur' => '\d+'], methods: ['POST'])]
    public function retirer(Request $request, Seance $seance, #[MapEntity(id: 'joueur')] Joueur $joueur): Response
    {
        $this->denyAccessUnlessGranted('CATEGORIE_GERER', $seance->getCategorie());
        $this->verifierJeton($request, 'retirer-'.$seance->getId());
        $presence = $seance->getPresence($joueur);
        if ($presence) {
            $seance->getPresences()->removeElement($presence);
            $this->em->flush();
            $this->addFlash('succes', $joueur->getNomComplet().' retiré de la séance.');
        }

        return $this->redirectToRoute('app_seance', ['id' => $seance->getId()], Response::HTTP_SEE_OTHER);
    }

    private function verifierJeton(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }
}
