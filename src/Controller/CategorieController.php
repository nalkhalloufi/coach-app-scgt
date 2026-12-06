<?php

namespace App\Controller;

use App\Entity\Categorie;
use App\Repository\InscriptionSaisonRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CategorieController extends AbstractController
{
    /** Effectif d'une catégorie, trié par prénom. Consultable par tous les coachs. */
    #[Route('/categories/{id}', name: 'app_categorie', requirements: ['id' => '\d+'])]
    public function voir(Categorie $categorie, InscriptionSaisonRepository $inscriptions): Response
    {
        return $this->render('categorie/voir.html.twig', [
            'categorie' => $categorie,
            'inscriptions' => $inscriptions->findParCategorie($categorie),
        ]);
    }
}
