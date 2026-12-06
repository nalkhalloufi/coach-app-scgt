<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\CreneauType;
use App\Entity\PeriodeSansEntrainement;
use App\Entity\Seance;
use App\Form\CreneauTypeType;
use App\Form\PeriodeSansEntrainementType;
use App\Form\SeanceExceptionnelleType;
use App\Repository\CreneauTypeRepository;
use App\Repository\PeriodeSansEntrainementRepository;
use App\Security\Voter\CategorieVoter;
use App\Service\PlanningCategorie;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Clock\ClockInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Planning commun d'une catégorie : créneaux types, périodes sans entraînement, séances exceptionnelles.
 */
#[Route('/categories/{categorie}/planning', requirements: ['categorie' => '\d+'])]
#[IsGranted(CategorieVoter::GERER, 'categorie')]
final class PlanningController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly PlanningCategorie $planning,
        private readonly ClockInterface $horloge,
    ) {
    }

    #[Route('', name: 'app_planning')]
    public function index(#[MapEntity(id: 'categorie')] Categorie $categorie, CreneauTypeRepository $creneaux, PeriodeSansEntrainementRepository $periodes): Response
    {
        return $this->render('planning/index.html.twig', [
            'categorie' => $categorie,
            'creneaux' => $creneaux->findParCategorie($categorie),
            'periodes' => $periodes->findParCategorie($categorie),
        ]);
    }

    #[Route('/creneaux/nouveau', name: 'app_creneau_nouveau')]
    public function nouveauCreneau(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie): Response
    {
        $saison = $categorie->getSaison();
        $aujourdhui = $this->horloge->now()->setTime(0, 0);
        $creneau = (new CreneauType())
            ->setCategorie($categorie)
            ->setDateDebut(max($saison->getDateDebut(), min($aujourdhui, $saison->getDateFin())))
            ->setDateFin($saison->getDateFin());

        return $this->formulaire($request, $categorie, CreneauTypeType::class, $creneau, 'Nouveau créneau');
    }

    #[Route('/creneaux/{id}/modifier', name: 'app_creneau_modifier', requirements: ['id' => '\d+'])]
    public function modifierCreneau(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie, #[MapEntity(id: 'id')] CreneauType $creneau): Response
    {
        $this->verifierCategorie($creneau->getCategorie(), $categorie);

        return $this->formulaire($request, $categorie, CreneauTypeType::class, $creneau, 'Modifier le créneau', supprimable: true);
    }

    #[Route('/creneaux/{id}/supprimer', name: 'app_creneau_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerCreneau(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie, #[MapEntity(id: 'id')] CreneauType $creneau): Response
    {
        $this->verifierCategorie($creneau->getCategorie(), $categorie);
        $this->verifierJeton($request, 'supprimer-creneau-'.$creneau->getId());
        $this->planning->supprimerCreneau($creneau);
        $this->addFlash('succes', 'Créneau supprimé. Les séances déjà saisies sont conservées.');

        return $this->redirectToRoute('app_planning', ['categorie' => $categorie->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/periodes/nouvelle', name: 'app_periode_nouvelle')]
    public function nouvellePeriode(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie): Response
    {
        return $this->formulaire($request, $categorie, PeriodeSansEntrainementType::class, (new PeriodeSansEntrainement())->setCategorie($categorie), 'Période sans entraînement');
    }

    #[Route('/periodes/{id}/modifier', name: 'app_periode_modifier', requirements: ['id' => '\d+'])]
    public function modifierPeriode(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie, #[MapEntity(id: 'id')] PeriodeSansEntrainement $periode): Response
    {
        $this->verifierCategorie($periode->getCategorie(), $categorie);

        return $this->formulaire($request, $categorie, PeriodeSansEntrainementType::class, $periode, 'Période sans entraînement', supprimable: true);
    }

    #[Route('/periodes/{id}/supprimer', name: 'app_periode_supprimer', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function supprimerPeriode(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie, #[MapEntity(id: 'id')] PeriodeSansEntrainement $periode): Response
    {
        $this->verifierCategorie($periode->getCategorie(), $categorie);
        $this->verifierJeton($request, 'supprimer-periode-'.$periode->getId());
        $this->em->remove($periode);
        $this->em->flush();
        $this->synchroniser($categorie, 'Période supprimée.');

        return $this->redirectToRoute('app_planning', ['categorie' => $categorie->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/seance-exceptionnelle', name: 'app_seance_exceptionnelle')]
    public function seanceExceptionnelle(Request $request, #[MapEntity(id: 'categorie')] Categorie $categorie): Response
    {
        $seance = (new Seance())->setCategorie($categorie)->setDate($this->horloge->now()->setTime(0, 0));
        $form = $this->createForm(SeanceExceptionnelleType::class, $seance);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($seance);
            $this->em->flush();
            $this->addFlash('succes', 'Séance exceptionnelle ajoutée.');

            return $this->redirectToRoute('app_seance', ['id' => $seance->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('planning/formulaire.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
            'titre' => 'Séance exceptionnelle',
            'suppression' => null,
        ]);
    }

    /**
     * @param class-string<\Symfony\Component\Form\FormTypeInterface> $type
     */
    private function formulaire(Request $request, Categorie $categorie, string $type, CreneauType|PeriodeSansEntrainement $objet, string $titre, bool $supprimable = false): Response
    {
        $form = $this->createForm($type, $objet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($objet);
            $this->em->flush();
            $this->synchroniser($categorie, 'Planning enregistré.');

            return $this->redirectToRoute('app_planning', ['categorie' => $categorie->getId()], Response::HTTP_SEE_OTHER);
        }

        $suppression = null;
        if ($supprimable) {
            $suppression = $objet instanceof CreneauType
                ? ['route' => 'app_creneau_supprimer', 'jeton' => 'supprimer-creneau-'.$objet->getId(), 'confirmation' => 'Supprimer ce créneau et ses séances à venir non saisies ?']
                : ['route' => 'app_periode_supprimer', 'jeton' => 'supprimer-periode-'.$objet->getId(), 'confirmation' => 'Supprimer cette période ? Les séances correspondantes seront recréées.'];
            $suppression['id'] = $objet->getId();
        }

        return $this->render('planning/formulaire.html.twig', [
            'categorie' => $categorie,
            'form' => $form,
            'titre' => $titre,
            'suppression' => $suppression,
        ]);
    }

    private function synchroniser(Categorie $categorie, string $message): void
    {
        $bilan = $this->planning->synchroniser($categorie);
        $details = array_filter([
            $bilan['creees'] ? $bilan['creees'].' séance(s) ajoutée(s)' : null,
            $bilan['supprimees'] ? $bilan['supprimees'].' séance(s) retirée(s)' : null,
        ]);
        $this->addFlash('succes', $message.($details ? ' '.ucfirst(implode(', ', $details)).'.' : ''));
    }

    private function verifierJeton(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
        }
    }

    private function verifierCategorie(?Categorie $attendue, Categorie $categorie): void
    {
        if ($attendue !== $categorie) {
            throw $this->createNotFoundException();
        }
    }
}
