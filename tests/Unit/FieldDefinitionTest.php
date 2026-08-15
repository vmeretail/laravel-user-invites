<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Tests\Unit;

use PHPUnit\Framework\TestCase;
use VmeRetail\UserInvites\Support\FieldDefinition;
use VmeRetail\UserInvites\Support\FieldType;

final class FieldDefinitionTest extends TestCase
{
    public function test_it_parses_a_full_definition(): void
    {
        $field = FieldDefinition::fromArray('role', [
            'label' => 'Role',
            'type' => 'select',
            'rules' => ['required', 'in:admin,member'],
            'default' => 'member',
            'options' => ['admin' => 'Admin', 'member' => 'Member'],
            'column' => false,
        ]);

        $this->assertSame('role', $field->key);
        $this->assertSame('Role', $field->label);
        $this->assertSame(FieldType::Select, $field->type);
        $this->assertSame(['required', 'in:admin,member'], $field->rules);
        $this->assertSame('member', $field->default);
        $this->assertSame(['admin' => 'Admin', 'member' => 'Member'], $field->options);
        $this->assertFalse($field->column);
    }

    public function test_it_defaults_type_to_text_and_titles_the_label_from_the_key(): void
    {
        $field = FieldDefinition::fromArray('first_name', ['rules' => ['required']]);

        $this->assertSame(FieldType::Text, $field->type);
        $this->assertSame('First Name', $field->label);
        $this->assertNull($field->default);
        $this->assertNull($field->column);
    }

    public function test_checkbox_fields_default_to_false(): void
    {
        $field = FieldDefinition::fromArray('is_admin', ['type' => 'checkbox']);

        $this->assertFalse($field->default);
    }

    public function test_collect_keys_definitions_by_field_key(): void
    {
        $fields = FieldDefinition::collect([
            'name' => ['rules' => ['required']],
            'is_admin' => ['type' => 'checkbox'],
        ]);

        $this->assertSame(['name', 'is_admin'], array_keys($fields));
        $this->assertSame('name', $fields['name']->key);
    }
}
