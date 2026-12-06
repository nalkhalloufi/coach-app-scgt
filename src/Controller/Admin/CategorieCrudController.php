<?php

namespace App\Controller\Admin;

use App\Entity\Categorie;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class CategorieCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Categorie::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Catégorie')
            ->setEntityLabelInPlural('Catégories')
            ->setDefaultSort(['saison' => 'DESC', 'nom' => 'ASC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('saison');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('saison', 'Saison')->renderAsNativeWidget();
        yield TextField::new('nom', 'Nom')->setHelp('Par exemple U13.');
        yield TextField::new('anneesNaissanceTexte', 'Années de naissance')
            ->setHelp('Séparées par des virgules, par exemple 2014 ou 2014, 2015.');
        yield BooleanField::new('mentalActif', 'Capacité « Mental »')
            ->renderAsSwitch(false)
            ->setHelp('Ajoute la capacité Mental sur les cartes joueurs de la catégorie.');
        yield AssociationField::new('equipes', 'Équipes')->onlyOnIndex();
    }
}
