<?php

namespace App\Concerns\Enum;

use Illuminate\Support\Collection;

trait WithFieldOptions
{
    use WithTitle;

    public static function withFieldOptions(string $value = '', bool $first = false): Collection
    {
        $withFieldOptions = collect(self::cases())
            ->map(function ($enum) {
                return collect([
                    'name' => $enum->name,
                    'value' => $enum->value,
                    'title' => $enum->title(),
                    'hasGroups' => $enum->hasGroups(),
                    'hasLength' => $enum->hasLength(),
                    'hasMulti' => $enum->hasMulti(),
                    'hasOptions' => $enum->hasOptions(),
                    'hasRows' => $enum->hasRows(),
                    'isInput' => $enum->isInput(),
                    'isFile' => $enum->isFile(),
                    'isOutput' => $enum->isOutput(),
                    'isHeading' => $enum->isHeading(),
                    'isRadio' => $enum->isRadio(),
                ]);
            })->filter(function ($item) use ($value) {
                return $value === '' || (int) $value === $item['value'];
            });

        return $first ? $withFieldOptions->first() : $withFieldOptions;
    }

    abstract public function hasGroups(): bool;

    abstract public function hasLength(): bool;

    abstract public function hasMulti(): bool;

    abstract public function hasOptions(): bool;

    abstract public function hasRows(): bool;

    abstract public function isInput(): bool;

    abstract public function isOutput(): bool;

    /**
     * Whether the field is a heading on the strategy presentation rather than a value.
     */
    abstract public function isHeading(): bool;

    abstract public function isFile(): bool;

    abstract public function isRadio(): bool;
}
