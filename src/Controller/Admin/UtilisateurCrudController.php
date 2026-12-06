<?php

namespace App\Controller\Admin;

use App\Entity\Utilisateur;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Comptes coachs et administrateurs.
 */
final class UtilisateurCrudController extends AbstractCrudController
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public static function getEntityFqcn(): string
    {
        return Utilisateur::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Compte')
            ->setEntityLabelInPlural('Coachs et admins')
            ->setDefaultSort(['prenom' => 'ASC', 'nom' => 'ASC'])
            ->setSearchFields(['prenom', 'nom', 'email']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('prenom', 'Prénom');
        yield TextField::new('nom', 'Nom');
        yield EmailField::new('email', 'Email');
        yield BooleanField::new('admin', 'Administrateur')
            ->renderAsSwitch(false)
            ->setHelp('Gère les saisons, les catégories et les comptes. Tous les comptes ont les droits de coach.');
        yield BooleanField::new('actif', 'Actif')
            ->renderAsSwitch(false)
            ->setHelp('Un compte inactif ne peut plus se connecter.');

        $nouveau = Crud::PAGE_NEW === $pageName;
        yield TextField::new('motDePasse', $nouveau ? 'Mot de passe' : 'Nouveau mot de passe')
            ->onlyOnForms()
            ->setFormType(RepeatedType::class)
            ->setFormTypeOptions([
                'mapped' => false,
                'required' => $nouveau,
                'type' => PasswordType::class,
                'first_options' => ['label' => $nouveau ? 'Mot de passe' : 'Nouveau mot de passe', 'attr' => ['autocomplete' => 'new-password']],
                'second_options' => ['label' => 'Confirmation', 'attr' => ['autocomplete' => 'new-password']],
                'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                'constraints' => [
                    ...($nouveau ? [new NotBlank()] : []),
                    new Length(min: 8, minMessage: 'Le mot de passe doit contenir au moins {{ limit }} caractères.'),
                ],
            ])
            ->setHelp($nouveau ? '8 caractères minimum.' : 'Laisser vide pour conserver le mot de passe actuel.');
    }

    public function createNewFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->ajouterHachageMotDePasse(parent::createNewFormBuilder($entityDto, $formOptions, $context));
    }

    public function createEditFormBuilder(EntityDto $entityDto, KeyValueStore $formOptions, AdminContext $context): FormBuilderInterface
    {
        return $this->ajouterHachageMotDePasse(parent::createEditFormBuilder($entityDto, $formOptions, $context));
    }

    private function ajouterHachageMotDePasse(FormBuilderInterface $builder): FormBuilderInterface
    {
        return $builder->addEventListener(FormEvents::POST_SUBMIT, function (FormEvent $event): void {
            $form = $event->getForm();
            $motDePasse = $form->get('motDePasse')->getData();
            if (!$form->isValid() || null === $motDePasse || '' === $motDePasse) {
                return;
            }

            /** @var Utilisateur $utilisateur */
            $utilisateur = $form->getData();
            $utilisateur->setPassword($this->hasher->hashPassword($utilisateur, $motDePasse));
        });
    }
}
