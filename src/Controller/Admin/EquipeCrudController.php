<?php

namespace App\Controller\Admin;

use App\Entity\Equipe;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class EquipeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Equipe::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Équipe')
            ->setEntityLabelInPlural('Équipes')
            ->setDefaultSort(['categorie' => 'ASC', 'nom' => 'ASC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('categorie');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('categorie', 'Catégorie')->renderAsNativeWidget();
        yield TextField::new('nom', 'Nom')->setHelp('Lettre de l\'équipe : A, B… (affichée « U13A »).');
        yield TextField::new('libelle', 'Libellé')->onlyOnIndex();
    }
}
