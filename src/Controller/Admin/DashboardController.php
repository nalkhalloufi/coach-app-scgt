<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Administration du club : réservée à ROLE_ADMIN (voir access_control dans security.yaml).
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirectToRoute('admin_utilisateur_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Administration SCGT')
            ->setFaviconPath('favicon.png');
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addAssetMapperEntry('admin');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('Retour à l\'application', 'fa fa-arrow-left', 'app_accueil');
        yield MenuItem::section('Club');
        yield MenuItem::linkTo(SaisonCrudController::class, 'Saisons', 'fa fa-calendar');
        yield MenuItem::linkTo(CategorieCrudController::class, 'Catégories', 'fa fa-layer-group');
        yield MenuItem::linkTo(EquipeCrudController::class, 'Équipes', 'fa fa-people-group');
        yield MenuItem::section('Personnes');
        yield MenuItem::linkTo(UtilisateurCrudController::class, 'Coachs et admins', 'fa fa-user');
        yield MenuItem::linkTo(AffectationCoachCrudController::class, 'Affectations', 'fa fa-link');
        yield MenuItem::linkTo(JoueurCrudController::class, 'Joueurs', 'fa fa-futbol');
    }
}
