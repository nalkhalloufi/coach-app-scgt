<?php

namespace App\Controller\Admin;

use App\Entity\AffectationCoach;
use App\Enum\RoleAffectation;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;

final class AffectationCoachCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AffectationCoach::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Affectation')
            ->setEntityLabelInPlural('Affectations des coachs')
            ->setDefaultSort(['categorie' => 'ASC']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('utilisateur')->add('categorie');
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('utilisateur', 'Coach')->renderAsNativeWidget();
        yield AssociationField::new('categorie', 'Catégorie')
            ->renderAsNativeWidget()
            ->setHelp('Donne accès aux joueurs, au planning et aux présences de la catégorie.');
        yield AssociationField::new('equipe', 'Équipe')
            ->renderAsNativeWidget()
            ->setRequired(false)
            ->setHelp('Facultatif : le coach gère alors les matchs de cette équipe.');
        yield ChoiceField::new('role', 'Rôle')
            ->setChoices(array_combine(
                array_map(static fn (RoleAffectation $r) => $r->libelle(), RoleAffectation::cases()),
                RoleAffectation::cases(),
            ))
            ->renderAsNativeWidget();
    }
}
