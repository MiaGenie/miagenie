<?php

namespace App\Models;

use App\Concerns\Models\HasTranslations;
use App\Enums\SubFieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inovector\Mixpost\Concerns\Model\HasUuid;

class VersionFieldSubField extends Model
{
    use HasTranslations;
    use HasUuid;

    /**
     * @var string
     */
    protected $table = 'genie_version_field_sub_fields';

    /**
     * @var string[]
     */
    protected $fillable = [
        'uuid',
        'field_id',
        'parent_id',
        'name',
        'sub_code_name',
        'description',
        'type',
        'min_length',
        'max_length',
        'pattern',
        'min_items',
        'max_items',
        'required',
        'enum_values',
        'icon',
        'icon_path',
        'class',
        'block',
        'editable',
        'position',
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'type' => SubFieldType::class,
        'name' => 'array',
        'description' => 'array',
        'enum_values' => 'array',
        'required' => 'boolean',
        'editable' => 'boolean',
    ];

    /**
     * @var array|string[]
     */
    public array $translatable = [
        'name',
        'description',
        'enum_values',
    ];

    /**
     * Translatable attributes whose value is a list rather than a text.
     *
     * The allowed values feed the schema's enum, so every locale holds a list of the same
     * length and order as the source; a translation is looked up by position.
     *
     * @var array|string[]
     */
    public array $translatableLists = [
        'enum_values',
    ];

    /**
     * Whether a sub-field of this shape may be edited before the strategy is approved.
     *
     * A value the user can change is editable; a structure is not. Objects and arrays of
     * objects are shapes rather than values. A value with a fixed list of options is editable
     * too: the strategy pages only let it be chosen from that list, never typed, and the save
     * refuses anything outside it (`App\Rules\StrategyOptionValues`).
     */
    public static function allowsEditing(SubFieldType $type, bool $hasChildren): bool
    {
        return match ($type) {
            SubFieldType::OBJECT => false,
            SubFieldType::ARRAY => ! $hasChildren,
            SubFieldType::STRING, SubFieldType::BOOLEAN => true,
        };
    }

    /**
     * Whether this sub-field may be edited, judged from its own children.
     */
    public function supportsEditing(): bool
    {
        $hasChildren = $this->relationLoaded('children')
            ? $this->children->isNotEmpty()
            : $this->children()->exists();

        return self::allowsEditing($this->type, $hasChildren);
    }

    /**
     * Whether the sub-field has a list of options in any locale.
     */
    public function hasOptions(): bool
    {
        return collect($this->getTranslations('enum_values'))
            ->flatten()
            ->contains(fn (mixed $value) => filled($value));
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(VersionField::class, 'field_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')
            ->oldest('position');
    }

    /**
     * The children of this sub-field with their own descendants eager loaded, so a tree of
     * any depth can be fetched in one pass.
     */
    public function childrenRecursive(): HasMany
    {
        return $this->children()->with('childrenRecursive');
    }
}
