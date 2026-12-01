<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Edited strategy content: a value with a fixed list of options must be one of them.
 *
 * Checked against the compiled schemas the strategy pages are drawn from (`StrategySchemas`), keyed
 * by field `code_name`, where a string's options are its `enum` and a list of strings carries them
 * on its `items`. The pages only let such a value be chosen from its list; this refuses whatever
 * else a request sends.
 *
 * A value the strategy already holds at the same place is let through even when it is not an
 * option, so an old answer — written before the list changed, or by the model in another wording —
 * never blocks a save the customer did not touch. The place ignores list positions, so removing an
 * item above it does not make it new.
 */
class StrategyOptionValues implements ValidationRule
{
    /**
     * @param  array<string, mixed>  $schemas  The page schemas, keyed by field code_name.
     * @param  array<string, mixed>  $stored  The strategy's content before this edit.
     */
    public function __construct(
        protected array $schemas,
        protected array $stored,
    ) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_array($value)) {
            return;
        }

        foreach ($value as $codeName => $fieldValue) {
            $schema = $this->schemas[$codeName] ?? null;

            if (! is_array($schema)) {
                continue;
            }

            $label = (string) ($schema['title'] ?? $codeName);

            $known = [];

            foreach ($this->optionValues($schema, $this->stored[$codeName] ?? null, (string) $codeName, $label) as $entry) {
                $known[$entry['path']][] = $entry['value'];
            }

            foreach ($this->optionValues($schema, $fieldValue, (string) $codeName, $label) as $entry) {
                if (in_array($entry['value'], $entry['options'], true) || in_array($entry['value'], $known[$entry['path']] ?? [], true)) {
                    continue;
                }

                $fail('genie.strategy_value_not_an_option')->translate([
                    'value' => $entry['value'],
                    'label' => $entry['label'],
                ]);
            }
        }
    }

    /**
     * Every string in the value that has options, with where it sits (list positions left out),
     * the options and the label of the sub-field it answers.
     *
     * @param  array<string, mixed>  $schema
     * @return array<int, array{path: string, value: string, options: array<int, mixed>, label: string}>
     */
    protected function optionValues(array $schema, mixed $value, string $path, string $label): array
    {
        if ($value === null) {
            return [];
        }

        $label = (string) ($schema['title'] ?? $label);

        return match ($this->typeOf($schema)) {
            'string' => is_string($value) && isset($schema['enum'])
                ? [['path' => $path, 'value' => $value, 'options' => (array) $schema['enum'], 'label' => $label]]
                : [],
            'array' => is_array($value) ? $this->itemValues((array) ($schema['items'] ?? []), $value, $path, $label) : [],
            'object' => is_array($value) ? $this->propertyValues($schema, $value, $path) : [],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $items
     * @param  array<int|string, mixed>  $value
     * @return array<int, array{path: string, value: string, options: array<int, mixed>, label: string}>
     */
    protected function itemValues(array $items, array $value, string $path, string $label): array
    {
        $found = [];

        foreach ($value as $item) {
            array_push($found, ...$this->optionValues([...$items, 'title' => $items['title'] ?? $label], $item, $path.'[]', $label));
        }

        return $found;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<int|string, mixed>  $value
     * @return array<int, array{path: string, value: string, options: array<int, mixed>, label: string}>
     */
    protected function propertyValues(array $schema, array $value, string $path): array
    {
        $found = [];

        foreach ((array) ($schema['properties'] ?? []) as $key => $property) {
            if (is_array($property) && array_key_exists($key, $value)) {
                array_push($found, ...$this->optionValues($property, $value[$key], $path.'.'.$key, (string) $key));
            }
        }

        return $found;
    }

    /**
     * Optional properties compile to a union with null, so the meaningful type is the other one.
     *
     * @param  array<string, mixed>  $schema
     */
    protected function typeOf(array $schema): ?string
    {
        $type = $schema['type'] ?? null;

        if (is_array($type)) {
            $type = collect($type)->first(fn (mixed $entry) => $entry !== 'null');
        }

        return is_string($type) ? $type : null;
    }
}
