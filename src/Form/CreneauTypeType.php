<?php

namespace App\Form;

use App\Entity\CreneauType;
use App\Enum\JourSemaine;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CreneauTypeType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('jourSemaine', EnumType::class, [
                'label' => 'Jour',
                'class' => JourSemaine::class,
                'choice_label' => static fn (JourSemaine $jour) => $jour->libelle(),
                'placeholder' => 'Choisir…',
            ])
            ->add('heureDebut', TimeType::class, ['row_attr' => ['class' => 'champ--demi'], 'label' => 'Début', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('heureFin', TimeType::class, ['row_attr' => ['class' => 'champ--demi'], 'label' => 'Fin', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('lieu', TextType::class, ['label' => 'Lieu', 'required' => false, 'attr' => ['placeholder' => 'Stade, gymnase…']])
            ->add('dateDebut', DateType::class, ['row_attr' => ['class' => 'champ--demi'], 
                'label' => 'À partir du',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
            ])
            ->add('dateFin', DateType::class, ['row_attr' => ['class' => 'champ--demi'], 
                'label' => 'Jusqu\'au',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'help' => 'Par défaut, jusqu\'à la fin de la saison.',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CreneauType::class]);
    }
}
