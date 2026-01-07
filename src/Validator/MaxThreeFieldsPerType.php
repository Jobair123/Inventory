<?php
// src/Validator/MaxThreeFieldsPerType.php
namespace App\Validator;

use Symfony\Component\Validator\Constraint;

#[\Attribute]   // 👈 makes it usable as an attribute
class MaxThreeFieldsPerType extends Constraint
{
    public $message = 'You can only add up to 3 fields of type "{{ type }}" in one inventory.';

    // 👇 tell Symfony this applies to the whole class, not a property
    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}