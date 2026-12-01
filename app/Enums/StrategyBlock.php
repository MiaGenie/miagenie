<?php

namespace App\Enums;

use Illuminate\Support\Collection;

/**
 * The layout a strategy sub-field's value is drawn with on the strategy pages, stored in the
 * sub-field's `block` column.
 *
 * No value lets the page infer the layout from the compiled schema, as it always has; a block
 * only overrides that choice. Each one fits a sub-field of a given type and shape, and a block
 * that does not fit is ignored rather than drawn wrong. A new layout is a case here plus its
 * component in `resources/js/Components/Genie/Strategy/Blocks`.
 */
enum StrategyBlock: string
{
    case STACK = 'stack';
    case CARDS = 'cards';
    case CHOICES = 'choices';
    case BULLETS = 'bullets';
    case NUMBERED_CARDS = 'numbered_cards';
    case CHECKBOX = 'checkbox';
    case TEXT = 'text';
    case HERO = 'hero';
    case CHIPS = 'chips';
    case TILES = 'tiles';
    case HIGHLIGHTS = 'highlights';
    case SWATCHES = 'swatches';
    case QUADRANTS = 'quadrants';
    case COLUMNS = 'columns';
    case COLLAPSIBLE = 'collapsible';
    case ACCORDION = 'accordion';
    case TIMELINE = 'timeline';
    case TABS = 'tabs';
    case OPTIONS = 'options';
    case SELECT = 'select';

    public function title(): string
    {
        return __('genie.strategy_block_'.$this->value);
    }

    /**
     * The sub-field types the block can draw. Only a choice from a list of options takes two: a
     * single value (a string) or several (an array of strings) are picked the same way.
     *
     * @return array<int, SubFieldType>
     */
    public function types(): array
    {
        return match ($this) {
            self::STACK,
            self::CARDS,
            self::CHOICES,
            self::QUADRANTS,
            self::COLUMNS,
            self::COLLAPSIBLE => [SubFieldType::OBJECT],
            self::BULLETS,
            self::NUMBERED_CARDS,
            self::CHIPS,
            self::TILES,
            self::HIGHLIGHTS,
            self::SWATCHES,
            self::ACCORDION,
            self::TIMELINE,
            self::TABS => [SubFieldType::ARRAY],
            self::CHECKBOX => [SubFieldType::BOOLEAN],
            self::TEXT, self::HERO => [SubFieldType::STRING],
            self::OPTIONS, self::SELECT => [SubFieldType::STRING, SubFieldType::ARRAY],
        };
    }

    /**
     * Whether the block needs children (true), must have none (false) or takes either (null).
     *
     * An array without children holds strings and one with children holds objects, so the two
     * array layouts split on it.
     */
    public function requiresChildren(): ?bool
    {
        return match ($this) {
            self::CHOICES,
            self::NUMBERED_CARDS,
            self::SWATCHES,
            self::ACCORDION,
            self::TIMELINE,
            self::TABS => true,
            self::BULLETS,
            self::CHIPS,
            self::TILES,
            self::HIGHLIGHTS,
            self::OPTIONS,
            self::SELECT => false,
            self::STACK,
            self::CARDS,
            self::QUADRANTS,
            self::COLUMNS,
            self::COLLAPSIBLE,
            self::CHECKBOX,
            self::TEXT,
            self::HERO => null,
        };
    }

    /**
     * Whether every child must be a boolean, the shape a multiple choice compiles to.
     */
    public function requiresBooleanChildren(): bool
    {
        return $this === self::CHOICES;
    }

    /**
     * Whether the sub-field must have a list of options (`enum_values`) for the block to choose from.
     */
    public function requiresEnum(): bool
    {
        return $this === self::OPTIONS || $this === self::SELECT;
    }

    /**
     * Whether the block can draw a sub-field of this type whose direct children are of these types,
     * with or without a list of options.
     *
     * @param  array<int, SubFieldType>  $childTypes
     */
    public function fits(SubFieldType $type, array $childTypes, bool $hasEnum = false): bool
    {
        if (! in_array($type, $this->types(), true)) {
            return false;
        }

        if ($this->requiresEnum() && ! $hasEnum) {
            return false;
        }

        if ($this->requiresChildren() !== null && $this->requiresChildren() !== ($childTypes !== [])) {
            return false;
        }

        if ($this->requiresBooleanChildren()) {
            foreach ($childTypes as $childType) {
                if ($childType !== SubFieldType::BOOLEAN) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * The stored block when it is one that fits the sub-field, otherwise null.
     *
     * @param  array<int, SubFieldType>  $childTypes
     */
    public static function resolve(?string $block, SubFieldType $type, array $childTypes, bool $hasEnum = false): ?self
    {
        $case = self::tryFrom((string) $block);

        return $case?->fits($type, $childTypes, $hasEnum) ? $case : null;
    }

    /**
     * The fitting block of a sub-field row, shaped as the admin form posts it and an export holds
     * it: `type` and `block` as plain values, `enum_values` as a list (the form) or as lists per
     * locale (an export), and the `children` rows beneath.
     *
     * @param  array<string, mixed>  $row
     */
    public static function forRow(array $row): ?self
    {
        $type = SubFieldType::tryFrom((int) ($row['type'] ?? 0));

        if ($type === null) {
            return null;
        }

        $childTypes = [];

        foreach ($type->hasChildren() ? (array) ($row['children'] ?? []) : [] as $child) {
            $childType = SubFieldType::tryFrom((int) (((array) $child)['type'] ?? 0));

            if ($childType !== null) {
                $childTypes[] = $childType;
            }
        }

        return self::resolve($row['block'] ?? null, $type, $childTypes, self::rowHasEnum($row));
    }

    /**
     * Whether a row holds any option, in either shape `forRow()` reads.
     *
     * @param  array<string, mixed>  $row
     */
    protected static function rowHasEnum(array $row): bool
    {
        return collect((array) ($row['enum_values'] ?? []))
            ->flatten()
            ->contains(fn (mixed $value) => filled($value));
    }

    /**
     * The blocks with what they fit, for the admin form to offer only the ones a sub-field can take.
     *
     * @return Collection<int, array{name: string, value: string, title: string, types: array<int, int>, requiresChildren: bool|null, requiresBooleanChildren: bool, requiresEnum: bool}>
     */
    public static function forEditor(): Collection
    {
        return collect(self::cases())
            ->map(fn (self $block) => [
                'name' => $block->name,
                'value' => $block->value,
                'title' => $block->title(),
                'types' => array_map(fn (SubFieldType $type) => $type->value, $block->types()),
                'requiresChildren' => $block->requiresChildren(),
                'requiresBooleanChildren' => $block->requiresBooleanChildren(),
                'requiresEnum' => $block->requiresEnum(),
            ]);
    }
}
