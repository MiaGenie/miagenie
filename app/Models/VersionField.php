<?php

namespace App\Models;

use App\Concerns\Models\HasTranslations;
use App\Enums\FormFieldFileType;
use App\Enums\FormFieldType;
use App\Enums\FormInputType;
use App\Enums\VersionGroupType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inovector\Mixpost\Concerns\Model\HasUuid;

class VersionField extends Model
{
    use HasTranslations;
    use HasUuid;

    /**
     * @var string
     */
    protected $table = 'genie_version_fields';

    /**
     * @var string[]
     */
    protected $fillable = [
        'uuid',
        'version_id',
        'group_type',
        'name',
        'code_name',
        'description',
        'sub_description',
        'field_type',
        'input_type',
        'file_type',
        'min_length',
        'max_length',
        'min_value',
        'max_value',
        'step',
        'rows',
        'is_multiple',
        'required',
        'genie_required',
        'hidden',
        'is_linkable',
        'display_title',
        'display_grouped',
        'display_field_title',
        'display_item_title',
        'display_faq_title',
        'display_faq_text',
        'class',
        'block',
        'icon',
        'icon_path',
        'position',
    ];

    /**
     * @var string[]
     */
    protected $casts = [
        'field_type' => FormFieldType::class,
        'input_type' => FormInputType::class,
        'file_type' => FormFieldFileType::class,
        'group_type' => VersionGroupType::class,
        'name' => 'array',
        'description' => 'array',
        'sub_description' => 'array',
    ];

    /**
     * @var array|string[]
     */
    public array $translatable = [
        'name',
        'description',
        'sub_description',
        'display_faq_title',
        'display_faq_text',
    ];

    /**
     * The fields the strategy presentation shows. A hidden field is still generated and still shown
     * for review between run steps — it can be there only to steer later steps, as the digital
     * channels decide which channel guidelines are written — but it is not part of the strategy
     * the customer reads.
     */
    public function scopeShownOnPresentation(Builder $query): Builder
    {
        return $query->where('hidden', false);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(Version::class, 'id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(VersionFieldOption::class, 'field_id')
            ->oldest('group')
            ->oldest('position');
    }

    /**
     * Every sub-field belonging to this field, at any depth.
     */
    public function subFields(): HasMany
    {
        return $this->hasMany(VersionFieldSubField::class, 'field_id')
            ->oldest('position');
    }

    /**
     * The top level of the sub-field tree, from which children are walked.
     */
    public function rootSubFields(): HasMany
    {
        return $this->subFields()->whereNull('parent_id');
    }
}
