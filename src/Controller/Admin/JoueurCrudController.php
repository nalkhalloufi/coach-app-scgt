<?php

namespace App\Controller\Admin;

use App\Entity\Joueur;
use App\Enum\Poste;
use App\Form\Admin\InscriptionSaisonType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Vue d'ensemble des joueurs pour les admins. Les coachs passent par /joueurs.
 */
final class JoueurCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Joueur::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Joueur')
            ->setEntityLabelInPlural('Joueurs')
            ->setDefaultSort(['nom' => 'ASC', 'prenom' => 'ASC'])
            ->setSearchFields(['prenom', 'nom', 'numeroLicence']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('poste')->add('actif');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('prenom', 'Prénom');
        yield TextField::new('nom', 'Nom');
        yield DateField::new('dateNaissance', 'Date de naissance');
        yield TextField::new('numeroLicence', 'Licence')->setRequired(false);
        yield ChoiceField::new('poste', 'Poste')
            ->setChoices(array_combine(array_map(static fn (Poste $p) => $p->libelle(), Poste::cases()), Poste::cases()))
            ->renderAsNativeWidget()
            ->setRequired(false);
        yield BooleanField::new('actif', 'Actif')->renderAsSwitch(false);
        yield CollectionField::new('inscriptions', 'Inscriptions par saison')
            ->setEntryType(InscriptionSaisonType::class)
            ->setEntryIsComplex()
            ->allowAdd()
            ->allowDelete()
            ->setFormTypeOption('by_reference', false)
            ->setHelp('Une ligne par saison : catégorie de référence et équipe habituelle (indicative).')
            ->hideOnIndex();
        yield TextField::new('inscriptionsResume', 'Saisons')->onlyOnIndex();
    }
}
