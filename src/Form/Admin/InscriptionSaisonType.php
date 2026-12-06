<?php

namespace App\Form\Admin;

use App\Entity\Categorie;
use App\Entity\Equipe;
use App\Entity\InscriptionSaison;
use App\Entity\Saison;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Une ligne « saison / catégorie / équipe » dans la fiche joueur de l'administration.
 */
final class InscriptionSaisonType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('saison', EntityType::class, [
                'label' => 'Saison',
                'class' => Saison::class,
                'choice_label' => 'libelle',
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('s')->orderBy('s.dateDebut', 'DESC'),
                'placeholder' => 'Choisir…',
            ])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie',
                'class' => Categorie::class,
                'choice_label' => 'nom',
                'group_by' => static fn (Categorie $c) => $c->getSaison()?->getLibelle(),
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('c')
                    ->join('c.saison', 's')->addSelect('s')
                    ->orderBy('s.dateDebut', 'DESC')->addOrderBy('c.nom', 'ASC'),
                'placeholder' => 'Choisir…',
            ])
            ->add('equipeHabituelle', EntityType::class, [
                'label' => 'Équipe habituelle',
                'class' => Equipe::class,
                'choice_label' => 'libelle',
                'group_by' => static fn (Equipe $e) => $e->getCategorie()?->getSaison()?->getLibelle(),
                'query_builder' => static fn (EntityRepository $r) => $r->createQueryBuilder('e')
                    ->join('e.categorie', 'c')->addSelect('c')
                    ->join('c.saison', 's')->addSelect('s')
                    ->orderBy('s.dateDebut', 'DESC')->addOrderBy('c.nom', 'ASC')->addOrderBy('e.nom', 'ASC'),
                'required' => false,
                'placeholder' => 'Aucune',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => InscriptionSaison::class]);
    }
}
