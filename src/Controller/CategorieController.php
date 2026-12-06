<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Entity\Utilisateur;
use App\Repository\CategorieRepository;
use App\Repository\InscriptionSaisonRepository;
use App\Service\SaisonCourante;
use App\Security\Voter\CategorieVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CategorieController extends AbstractController
{
    /** Catégories de la saison : celles du coach avec leurs raccourcis, puis les autres du club. */
    #[Route('/categories', name: 'app_categories')]
    public function index(
        #[CurrentUser] Utilisateur $utilisateur,
        SaisonCourante $saisonCourante,
        CategorieRepository $categories,
        InscriptionSaisonRepository $inscriptions,
    ): Response {
        $saison = $saisonCourante->get();
        if (!$saison) {
            return $this->render('saison/aucune.html.twig');
        }
        $miennes = $categories->findGerees($utilisateur, $saison, false);

        return $this->render('categorie/index.html.twig', [
            'saison' => $saison,
            'miennes' => $miennes,
            'autres' => array_values(array_filter($categories->findBySaison($saison), static fn ($c) => !\in_array($c, $miennes, true))),
            'effectifs' => $inscriptions->compterParCategorie($saison),
        ]);
    }

    /** Effectif d'une catégorie, trié par prénom. Consultable par tous les coachs. */
    #[Route('/categories/{id}', name: 'app_categorie', requirements: ['id' => '\d+'])]
    public function voir(Categorie $categorie, InscriptionSaisonRepository $inscriptions): Response
    {
        return $this->render('categorie/voir.html.twig', [
            'categorie' => $categorie,
            'inscriptions' => $inscriptions->findParCategorie($categorie),
        ]);
    }

    /**
     * Répartition rapide des joueurs de la catégorie dans ses équipes (équipe habituelle).
     * Les joueurs non cochés restent sans équipe.
     */
    #[Route('/categories/{id}/equipes', name: 'app_categorie_equipes', requirements: ['id' => '\d+'])]
    #[IsGranted(CategorieVoter::GERER, 'categorie')]
    public function repartir(
        Request $request,
        Categorie $categorie,
        InscriptionSaisonRepository $inscriptions,
        EntityManagerInterface $em,
    ): Response {
        $liste = $inscriptions->findParCategorie($categorie);
        $equipes = [];
        foreach ($categorie->getEquipes() as $equipe) {
            $equipes[$equipe->getId()] = $equipe;
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('equipes-'.$categorie->getId(), $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton de sécurité invalide, rechargez la page.');
            }

            /** @var array<int|string, string> $choix identifiant d'inscription => identifiant d'équipe ('' = aucune) */
            $choix = $request->getPayload()->all('equipes');
            $modifies = 0;
            foreach ($liste as $inscription) {
                if (!\array_key_exists($inscription->getId(), $choix)) {
                    continue;
                }
                $valeur = (string) $choix[$inscription->getId()];
                if ('' !== $valeur && !isset($equipes[(int) $valeur])) {
                    continue; // équipe d'une autre catégorie : ignorée
                }
                $equipe = '' === $valeur ? null : $equipes[(int) $valeur];
                if ($inscription->getEquipeHabituelle() !== $equipe) {
                    $inscription->setEquipeHabituelle($equipe);
                    ++$modifies;
                }
            }
            $em->flush();
            $this->addFlash('succes', $modifies ? \sprintf('%d joueur(s) changé(s) d\'équipe.', $modifies) : 'Aucun changement.');

            return $this->redirectToRoute('app_categorie', ['id' => $categorie->getId()], Response::HTTP_SEE_OTHER);
        }

        return $this->render('categorie/equipes.html.twig', [
            'categorie' => $categorie,
            'inscriptions' => $liste,
        ]);
    }
}
