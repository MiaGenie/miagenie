<?php

namespace App\Models;

use App\Concerns\Models\HasLocaleContent;
use App\Concerns\Models\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Inovector\Mixpost\Concerns\Model\HasUuid;

/**
 * A group of FAQs, shown as a tab (desktop) or section (mobile) of the FAQs page.
 *
 * Its name is a label rather than content, so unlike FAQs it falls back to another locale
 * (`labelIn()`) instead of hiding the FAQs filed under it.
 */
class FaqCategory extends Model
{
    use HasLocaleContent;
    use HasTranslations;
    use HasUuid;

    /**
     * @var string
     */
    protected $table = 'genie_faq_categories';

    /**
     * @var string[]
     */
    protected $fillable = [
        'uuid',
        'name',
        'description',
        'position',
    ];

    /**
     * @var array<int, string>
     */
    public array $translatable = [
        'name',
        'description',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'position' => 'integer',
    ];

    public function requiredTranslatables(): array
    {
        return ['name'];
    }

    public function faqs(): BelongsToMany
    {
        return $this->belongsToMany(Faq::class, 'genie_faq_category', 'faq_category_id', 'faq_id');
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }
}
