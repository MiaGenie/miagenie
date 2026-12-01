<?php

namespace App\Enums;

use App\Concerns\Enum\WithTitle;

/**
 * How a visual strategy field (a heading, `FormFieldType::isHeading()`) lays out the fields grouped
 * under it on the strategy presentation, stored in its `block` column. No value is the stack.
 *
 * The group holds the run of fields right after the heading whose section is
 * `StrategySection::GROUPED`.
 */
enum StrategyGroupLayout: string
{
    use WithTitle;

    case STACK = 'stack';
    case TABS = 'tabs';
    case ACCORDION = 'accordion';
    case TILES = 'tiles';

    public function title(): string
    {
        return __('genie.strategy_group_'.$this->value);
    }
}
