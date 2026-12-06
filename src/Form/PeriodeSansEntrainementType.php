<?php

namespace App\Form;

use App\Entity\PeriodeSansEntrainement;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class PeriodeSansEntrainementType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('motif', TextType::class, ['label' => 'Motif', 'attr' => ['placeholder' => 'Vacances de Noël, terrain fermé…']])
            ->add('dateDebut', DateType::class, ['row_attr' => ['class' => 'champ--demi'], 'label' => 'Du', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('dateFin', DateType::class, ['row_attr' => ['class' => 'champ--demi'], 'label' => 'Au (inclus)', 'widget' => 'single_text', 'input' => 'datetime_immutable']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PeriodeSansEntrainement::class]);
    }
}
