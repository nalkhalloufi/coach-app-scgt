<?php

namespace App\Controller;

use App\Entity\InscriptionSaison;
use App\Entity\Joueur;
use App\Entity\Utilisateur;
use App\Form\InscriptionJoueurType;
use App\Repository\CategorieRepository;
use App\Repository\PresenceRepository;
use App\Security\Voter\CategorieVoter;
use App\Security\Voter\JoueurVoter;
use App\Service\SaisonCourante;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/joueurs')]
final class JoueurController extends AbstractController
{
    public function __construct(
        private readonly SaisonCourante $saisonCourante,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /** Recherche dans tout le club (composant RechercheJoueurs). */
    #[Route('', name: 'app_joueurs')]
    public function index(): Response
    {
        if (!$this->saisonCourante->get()) {
            return $this->render('saison/aucune.html.twig');
        }

        return $this->render('joueur/index.html.twig');
    }

    #[Route('/{id}', name: 'app_joueur', requirements: ['id' => '\d+'])]
    public function voir(Joueur $joueur, PresenceRepository $presences): Response
    {
        $saison = $this->saisonCourante->get();
        $liste = $saison ? $presences->findParJoueur($joueur, $saison) : [];

        return $this->render('joueur/voir.html.twig', [
            'joueur' => $joueur,
            'inscription' => $saison ? $joueur->getInscription($saison) : null,
            'saison' => $saison,
            'bilan' => PresenceRepository::bilan($liste),
            'absences' => array_values(array_filter($liste, static fn ($p) => 'PRESENT' !== $p->getStatut()->value)),
        ]);
    }

    #[Route('/nouveau', name: 'app_joueur_nouveau')]
    public function nouveau(
        Request $request,
        #[CurrentUser] Utilisateur $utilisateur,
        CategorieRepository $categories,
        #[MapQueryParameter('categorie')] ?int $categorieId = null,
    ): Response {
        $saison = $this->saisonCourante->get();
        if (!$saison) {
            return $this->render('saison/aucune.html.twig');
        }

        $categorie = $categorieId ? $categories->find($categorieId) : null;
        if ($categorie && $categorie->getSaison() !== $saison) {
            $categorie = null;
        }

        if ($categorie) {
            $this->denyAccessUnlessGranted(CategorieVoter::GERER, $categorie);
        } elseif (!$categories->findGerees($utilisateur, $saison)) {
            throw $this->createAccessDeniedException('Vous n\'êtes affecté à aucune catégorie cette saison.');
        }

        $inscription = (new InscriptionSaison(new Joueur(), $saison))->setCategorie($categorie);

        return $this->formulaire($request, $utilisateur, $inscription, 'Joueur ajouté.');
    }

    #[Route('/{id}/modifier', name: 'app_joueur_modifier', requirements: ['id' => '\d+'])]
    #[IsGranted(JoueurVoter::MODIFIER, 'joueur')]
    public function modifier(Request $request, Joueur $joueur, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $saison = $this->saisonCourante->get();
        if (!$saison) {
            return $this->render('saison/aucune.html.twig');
        }

        // Pas encore inscrit cette saison : la modification vaut réinscription
        $inscription = $joueur->getInscription($saison) ?? new InscriptionSaison($joueur, $saison);

        return $this->formulaire($request, $utilisateur, $inscription, 'Fiche mise à jour.');
    }

    private function formulaire(Request $request, Utilisateur $utilisateur, InscriptionSaison $inscription, string $message): Response
    {
        $form = $this->createForm(InscriptionJoueurType::class, $inscription, [
            'utilisateur' => $utilisateur,
            'saison' => $inscription->getSaison(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $joueur = $inscription->getJoueur();
            $this->em->persist($joueur);
            $this->em->flush();
            $this->addFlash('succes', $message);

            return $this->redirectToRoute('app_joueur', ['id' => $joueur->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('joueur/formulaire.html.twig', [
            'form' => $form,
            'joueur' => $inscription->getJoueur(),
        ]);
    }
}
