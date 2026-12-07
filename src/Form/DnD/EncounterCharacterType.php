<?php

declare(strict_types=1);

namespace App\Form\DnD;

use App\Entity\DndCharacter;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

class EncounterCharacterType extends AbstractType
{
    public function buildForm(
        FormBuilderInterface $builder,
        array $options
    ): void {
        $builder
            ->add('character', EntityType::class, [
                'class' => DndCharacter::class,
                'choices' => $options['characters'],
                'choice_label' => 'name',
                'label' => 'Character',
                'placeholder' => 'Select your character',
                'required' => true,
                'constraints' => [
                    new Assert\NotNull(),
                ],
            ])
            ->add('initiative', IntegerType::class, [
                'label' => 'Initiative',
                'required' => true,
                'constraints' => [
                    new Assert\NotNull(),
                ],
            ]);
    }

    public function configureOptions(
        OptionsResolver $resolver
    ): void {
        $resolver->setDefaults([
            'data_class' => null,
        ]);

        $resolver->setRequired('characters');
        $resolver->setAllowedTypes('characters', 'array');
    }
}
