<?php

namespace App\Form;

use App\Entity\Inventory;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\CallbackTransformer;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;

class InventoryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title')
            ->add('descriptionMd')
            ->add('descriptionHtml')
            ->add('category')
            ->add('tags', TextType::class, [
                'required' => false,
                'label' => 'Tags (comma separated)',
            ])
            ->add('isPublic')
            ->add('version', HiddenType::class)
            // 👇 Add collection for custom fields
            ->add('fields', CollectionType::class, [
                'entry_type' => InventoryFieldType::class, // you’ll create this form
                'allow_add' => true,
                'allow_delete' => true,
                'by_reference' => false,
                'label' => 'Custom Fields',
            ])
                    ->add('customIdFormat', TextType::class, [
            'required' => true,
            'label' => 'Custom ID Format',
            'attr' => [
                'placeholder' => 'e.g. CAND-{YYYY}-{SEQ}'
            ],
            'help' => 'Available placeholders: {YYYY}, {MM}, {DD}, {SEQ}, {RND4}, {GUID}'
        ]);

       

        // Transform array <-> string for tags
        $builder->get('tags')
            ->addModelTransformer(new CallbackTransformer(
                fn ($tagsArray) => $tagsArray ? implode(', ', $tagsArray) : '',
                fn ($tagsString) => $tagsString ? array_map('trim', explode(',', $tagsString)) : []
            ));
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Inventory::class,
        ]);
    }
}