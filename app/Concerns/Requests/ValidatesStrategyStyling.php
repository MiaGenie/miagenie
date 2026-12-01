<?php

namespace App\Concerns\Requests;

use App\Enums\FormFieldType;
use App\Enums\StrategyGroupLayout;
use App\Enums\StrategySection;
use App\Enums\StrategyStyle;
use App\Enums\VersionGroupType;
use App\Rules\StrategyStyleTokens;
use Illuminate\Validation\Rule;

/**
 * A field's styling on the strategy pages: `block` picks how its section is presented (or, for a
 * visual field, how the fields grouped under it are laid out) and `class` holds its style tokens.
 * Only a strategy field is presented there, so any other stores neither, whatever was sent. The
 * group and the field type are read from the form, since an admin may change either on the same
 * save.
 */
trait ValidatesStrategyStyling
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function stylingRules(): array
    {
        return [
            'block' => ['nullable', Rule::enum($this->isHeading() ? StrategyGroupLayout::class : StrategySection::class)],
            'class' => ['nullable', 'max:255', new StrategyStyleTokens],
        ];
    }

    /**
     * @return array{block: string|null, class: string|null}
     */
    protected function stylingAttributes(): array
    {
        $supported = VersionGroupType::tryFrom((int) $this->input('group_type'))?->supportsStyling() ?? false;

        if (! $supported) {
            return ['block' => null, 'class' => null];
        }

        return [
            'block' => StrategySection::blockFor($this->fieldType(), $this->input('block')),
            'class' => StrategyStyle::sanitize($this->input('class')),
        ];
    }

    /**
     * Whether the field is a visual heading, whose block is a group layout.
     */
    protected function isHeading(): bool
    {
        return $this->fieldType()?->isHeading() ?? false;
    }

    protected function fieldType(): ?FormFieldType
    {
        return FormFieldType::tryFrom((int) $this->input('field_type'));
    }
}
