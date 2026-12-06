<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Repository\CategorieRepository;
use App\Repository\InscriptionSaisonRepository;
use App\Repository\SeanceRepository;
use Psr\Clock\ClockInterface;
use App\Service\SaisonCourante;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class AccueilController extends AbstractController
{
    #[Route('/', name: 'app_accueil')]
    public function index(
        #[CurrentUser] Utilisateur $utilisateur,
        SaisonCourante $saisonCourante,
        CategorieRepository $categories,
        InscriptionSaisonRepository $inscriptions,
        SeanceRepository $seances,
        ClockInterface $horloge,
    ): Response {
        $saison = $saisonCourante->get();
        $maintenant = $horloge->now();

        return $this->render('accueil/index.html.twig', [
            'saison' => $saison,
            'categories' => $saison ? $categories->findGerees($utilisateur, $saison) : [],
            'effectifs' => $saison ? $inscriptions->compterParCategorie($saison) : [],
            'a_completer' => $saison ? $seances->findACompleter($utilisateur, $saison, $maintenant) : [],
            'prochaines' => $saison ? \array_slice($seances->findAVenir($utilisateur, $saison, $maintenant, 7), 0, 3) : [],
        ]);
    }
}
