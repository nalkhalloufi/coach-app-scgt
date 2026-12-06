<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\CategorieRepository;
use App\Repository\InscriptionSaisonRepository;
use App\Repository\SeanceRepository;
use Psr\Clock\ClockInterface;
use App\Service\SaisonCourante;
use App\Service\VueCoach;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil')]
    public function index(
        Request $request,
        VueCoach $vue,
        #[CurrentUser] Utilisateur $utilisateur,
        SaisonCourante $saisonCourante,
        CategorieRepository $categories,
        InscriptionSaisonRepository $inscriptions,
        SeanceRepository $seances,
        ClockInterface $horloge,
    ): Response {
        $saison = $saisonCourante->get();
        $maintenant = $horloge->now();
        $toutLeClub = $saison && $vue->toutLeClub($request, $utilisateur, $saison);

        $prochaine = $saison ? $seances->findProchaine($utilisateur, $saison, $maintenant, $toutLeClub) : null;

        return $this->render('accueil/index.html.twig', [
            'prochaine' => $prochaine,
            'en_cours' => $prochaine?->isEnCours($maintenant) ?? false,
            'saison' => $saison,
            'tout_le_club' => $toutLeClub,
            'categories' => $saison ? $categories->findGerees($utilisateur, $saison, $toutLeClub) : [],
            'effectifs' => $saison ? $inscriptions->compterParCategorie($saison) : [],
            'a_completer' => $saison ? $seances->findACompleter($utilisateur, $saison, $maintenant, $toutLeClub) : [],
            'prochaines' => $saison ? \array_slice(array_values(array_filter($seances->findAVenir($utilisateur, $saison, $maintenant, 7, $toutLeClub), static fn ($s) => $s !== $prochaine)), 0, 3) : [],
        ]);
    }
}
