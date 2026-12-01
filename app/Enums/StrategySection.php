<?php

namespace App\Enums;

use App\Concerns\Enum\WithTitle;

/**
 * How a strategy field's section is presented on the strategy pages, stored in the field's
 * `block` column. No value is the standard card.
 *
 * A merged field has no card of its own: it is drawn inside the previous field's card, under its
 * name. The first field of a page has nothing to merge into and is drawn as a card.
 *
 * A grouped field joins the group of the visual field (a heading) before it, as do the grouped
 * fields that follow it; the heading's own `block` is a `StrategyGroupLayout`. With no heading
 * before it, it is drawn as a card.
 */
enum StrategySection: string
{
    use WithTitle;

    case CARD = 'card';
    case FEATURE = 'feature';
    case COMPACT = 'compact';
    case MERGED = 'merged';
    case GROUPED = 'grouped';

    public function title(): string
    {
        return __('genie.strategy_section_'.$this->value);
    }

    /**
     * The `block` a strategy field of this type may store: a group layout for a visual field (a
     * heading), a section for any other, or null when the value is neither. Shared by the field
     * forms and the version import, so both keep the same values.
     */
    public static function blockFor(?FormFieldType $type, ?string $block): ?string
    {
        if ($type?->isHeading()) {
            return StrategyGroupLayout::tryFrom((string) $block)?->value;
        }

        return self::tryFrom((string) $block)?->value;
    }
}
