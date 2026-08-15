<?php

declare(strict_types=1);

namespace VmeRetail\UserInvites\Support;

use Illuminate\Support\Str;

/**
 * A single configurable invite-time or accept-time field, parsed from the
 * array shape used in both the config file and the plugin's fluent API:
 *
 *     'is_admin' => [
 *         'label' => 'Administrator',
 *         'type' => 'checkbox',
 *         'rules' => ['boolean'],
 *         'default' => false,
 *     ],
 */
final readonly class FieldDefinition
{
    /**
     * @param  list<mixed>  $rules
     * @param  array<array-key, string>  $options
     */
    public function __construct(
        public string $key,
        public string $label,
        public FieldType $type = FieldType::Text,
        public array $rules = [],
        public mixed $default = null,
        public array $options = [],
        public ?bool $column = null,
    ) {}

    /**
     * @param  array{label?: string, type?: string, rules?: list<mixed>, default?: mixed, options?: array<array-key, string>, column?: bool}  $definition
     */
    public static function fromArray(string $key, array $definition): self
    {
        $type = FieldType::from($definition['type'] ?? 'text');

        return new self(
            key: $key,
            label: $definition['label'] ?? Str::of($key)->replace('_', ' ')->title()->toString(),
            type: $type,
            rules: $definition['rules'] ?? [],
            default: $definition['default'] ?? ($type === FieldType::Checkbox ? false : null),
            options: $definition['options'] ?? [],
            column: $definition['column'] ?? null,
        );
    }

    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @return array<string, self>
     */
    public static function collect(array $fields): array
    {
        $definitions = [];

        foreach ($fields as $key => $definition) {
            $definitions[$key] = self::fromArray($key, $definition);
        }

        return $definitions;
    }
}
