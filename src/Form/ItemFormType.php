<?php
// src/Form/ItemFormType.php
namespace App\Form;

use App\Entity\Item;
use App\Entity\InventoryField;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;

class ItemFormType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var Item $item */
        $item = $options['data'] ?? null;
        $inventory = $options['inventory'];

        // Base Item fields (adjust to your entity)
        $builder->add('customId', TextType::class, [
            'disabled' => true,   // show but not editable
            'label' => 'Generated Custom ID',
        ]);

         // Hidden version field for optimistic locking
        $builder->add('version', HiddenType::class,[
            'data' => $item ? $item->getVersion() : null,
            'mapped' => true,
        ]);


        // Dynamic fields from InventoryField
        foreach ($inventory->getFields() as $field) {
            /** @var InventoryField $field */
            $builder->add('field_'.$field->getId(), $this->mapType($field->getType()), [
                'label' => $field->getTitle(),
                'required' => $field->isRequired(), // could be $field->isRequired() if I add that property
                'help' => $field->getDescription(),
                'attr' => [
                    'placeholder' => 'Enter '.$field->getTitle(),
                ],
                 'mapped' => false,
                // 'data' => $field->getDefaultValue(), // if I add defaultValue property
            ]);
        }
    }

    private function mapType(string $type): string
    {
        return match ($type) {
            'text_single' => TextType::class,
            'text_multi'  => TextareaType::class,
            'number'      => IntegerType::class,
            'link'        => UrlType::class,       // 
            'boolean'     => CheckboxType::class,
            default       => TextType::class,
        };
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Item::class,
            'inventory' => null,
        ]);
        $resolver->setRequired('inventory');
    }
}