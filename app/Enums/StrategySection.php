<?php

namespace App\Enums;

use App\Concerns\Enum\WithTitle;

/**
 * How a strategy field's section is presented on the strategy pages, stored in the field's
 * `block` column. No value is the standard card.
 *
 * A merged field has no card of its own: it is drawn inside the previous field's card, under its
 * name. The first field of a page has nothing to merge into and is drawn as a card.
 */
enum StrategySection: string
{
    use WithTitle;

    case CARD = 'card';
    case FEATURE = 'feature';
    case COMPACT = 'compact';
    case MERGED = 'merged';

    public function title(): string
    {
        return __('genie.strategy_section_'.$this->value);
    }
}
