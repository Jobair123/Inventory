<?php
// src/Validator/MaxThreeFieldsPerTypeValidator.php
namespace App\Validator;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use App\Entity\Inventory;

class MaxThreeFieldsPerTypeValidator extends ConstraintValidator
{
    public function validate($inventory, Constraint $constraint)
    {
        if (!$inventory instanceof Inventory) {
            return;
        }

        $counts = [];
        foreach ($inventory->getFields() as $field) {
            $type = $field->getType();
            $counts[$type] = ($counts[$type] ?? 0) + 1;

            if ($counts[$type] > 3) {
                $this->context->buildViolation($constraint->message)
                    ->setParameter('{{ type }}', $type)
                    ->addViolation();
            }
        }
    }
}