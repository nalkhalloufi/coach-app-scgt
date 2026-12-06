<?php

namespace App\Form;

use App\Entity\Seance;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TimeType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class SeanceExceptionnelleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('date', DateType::class, ['label' => 'Date', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('heureDebut', TimeType::class, ['row_attr' => ['class' => 'champ--demi'], 'label' => 'Début', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('heureFin', TimeType::class, ['row_attr' => ['class' => 'champ--demi'], 'label' => 'Fin', 'widget' => 'single_text', 'input' => 'datetime_immutable'])
            ->add('lieu', TextType::class, ['label' => 'Lieu', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Seance::class]);
    }
}
