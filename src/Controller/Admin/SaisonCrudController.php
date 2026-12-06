<?php

namespace App\Controller\Admin;

use App\Entity\Saison;
use App\Repository\SaisonRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class SaisonCrudController extends AbstractCrudController
{
    public function __construct(private readonly SaisonRepository $saisons)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Saison::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Saison')
            ->setEntityLabelInPlural('Saisons')
            ->setDefaultSort(['dateDebut' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('libelle', 'Saison')->setHelp('Format : 2026-2027');
        yield DateField::new('dateDebut', 'Début');
        yield DateField::new('dateFin', 'Fin');
        yield BooleanField::new('active', 'Saison en cours')
            ->renderAsSwitch(false)
            ->setHelp('Une seule saison est en cours : activer celle-ci désactive les autres.');
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->garantirUneSeuleSaisonActive($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->garantirUneSeuleSaisonActive($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function garantirUneSeuleSaisonActive(Saison $saison): void
    {
        if ($saison->isActive()) {
            $this->saisons->desactiverAutres($saison);
        }
    }
}
