<?php

namespace Tests\Unit;

use App\Enums\SubFieldType;
use App\Models\VersionFieldSubField;
use Tests\TestCase;

class VersionFieldSubFieldTest extends TestCase
{
    public function test_a_string_is_editable(): void
    {
        // One with options too: the pages only let it be chosen from them.
        $this->assertTrue(
            VersionFieldSubField::allowsEditing(SubFieldType::STRING, false)
        );
    }

    public function test_a_value_with_options_is_editable(): void
    {
        $subField = new VersionFieldSubField([
            'name' => ['en-GB' => 'Priority'],
            'sub_code_name' => 'priority',
            'type' => SubFieldType::STRING,
            'enum_values' => ['en-GB' => ['Critical', 'High', 'Medium']],
        ]);

        $subField->setRelation('children', collect());

        $this->assertTrue($subField->supportsEditing());
    }

    public function test_an_object_is_never_editable(): void
    {
        $this->assertFalse(
            VersionFieldSubField::allowsEditing(SubFieldType::OBJECT, true)
        );

        $this->assertFalse(
            VersionFieldSubField::allowsEditing(SubFieldType::OBJECT, false)
        );
    }

    public function test_an_array_is_editable_only_while_it_holds_plain_strings(): void
    {
        // Children are what turn an array's items into objects.
        $this->assertTrue(
            VersionFieldSubField::allowsEditing(SubFieldType::ARRAY, false)
        );

        $this->assertFalse(
            VersionFieldSubField::allowsEditing(SubFieldType::ARRAY, true)
        );
    }

    public function test_a_boolean_is_editable(): void
    {
        $this->assertTrue(
            VersionFieldSubField::allowsEditing(SubFieldType::BOOLEAN, false)
        );
    }

    public function test_the_instance_judges_itself_from_its_own_children(): void
    {
        $subField = new VersionFieldSubField([
            'name' => ['en-GB' => 'Pillars'],
            'sub_code_name' => 'pillars',
            'type' => SubFieldType::ARRAY,
        ]);

        $subField->setRelation('children', collect([new VersionFieldSubField]));

        $this->assertFalse($subField->supportsEditing());

        $subField->setRelation('children', collect());

        $this->assertTrue($subField->supportsEditing());
    }
}
