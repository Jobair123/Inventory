<?php

namespace App\Form;

use App\Entity\InventoryField;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

class InventoryFieldType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', null, [
                'label' => 'Field Title',
                'attr' => ['placeholder' => 'Enter field name'],
            ])
            ->add('type', ChoiceType::class, [
                'label' => 'Field Type',
                'choices' => [
                    'Single-line text' => 'text_single',
                    'Multi-line text' => 'text_multi',
                    'Number' => 'number',
                    'Boolean (Yes/No)' => 'boolean',
                    'Link/URL' => 'link',
                ],
                'placeholder' => 'Choose a type',
            ])
            ->add('description', TextareaType::class, [
                'label' => 'Description',
                'required' => false,
                'attr' => ['rows' => 2, 'placeholder' => 'Optional description'],
            ])
            ->add('showInTable', CheckboxType::class, [
                'label' => 'Show in table view',
                'required' => false,
            ])
            ->add('position', IntegerType::class, [
                'label' => 'Position',
                'attr' => ['min' => 0],
            ]);
         
           
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => InventoryField::class,
        ]);
    }
}