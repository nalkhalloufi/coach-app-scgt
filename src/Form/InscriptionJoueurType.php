<?php

namespace App\Form;

use App\Entity\Categorie;
use App\Entity\Equipe;
use App\Entity\InscriptionSaison;
use App\Entity\Saison;
use App\Entity\Utilisateur;
use App\Repository\CategorieRepository;
use App\Repository\EquipeRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Fiche joueur + inscription pour la saison en cours, en un seul formulaire.
 * Les catégories et équipes proposées sont limitées à celles que le coach gère.
 */
final class InscriptionJoueurType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Utilisateur $utilisateur */
        $utilisateur = $options['utilisateur'];
        /** @var Saison $saison */
        $saison = $options['saison'];

        $builder
            ->add('joueur', JoueurType::class, ['label' => false])
            ->add('categorie', EntityType::class, [
                'label' => 'Catégorie '.$saison->getLibelle(),
                'class' => Categorie::class,
                'query_builder' => static fn (CategorieRepository $r) => $r->qbGerees($utilisateur, $saison),
                'choice_label' => 'nom',
                'placeholder' => 'Choisir…',
            ])
            ->add('equipeHabituelle', EntityType::class, [
                'label' => 'Équipe habituelle',
                'class' => Equipe::class,
                'query_builder' => static fn (EquipeRepository $r) => $r->qbGerees($utilisateur, $saison),
                'choice_label' => 'libelle',
                'required' => false,
                'placeholder' => 'Aucune',
                'help' => 'Indicative : le joueur peut être convoqué dans n\'importe quelle équipe du club.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults(['data_class' => InscriptionSaison::class])
            ->setRequired(['utilisateur', 'saison'])
            ->setAllowedTypes('utilisateur', Utilisateur::class)
            ->setAllowedTypes('saison', Saison::class);
    }
}
