<?php

namespace App\Models;

use App\Concerns\Models\HasLocaleContent;
use App\Concerns\Models\HasTranslations;
use App\Enums\GeniePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Inovector\Mixpost\Concerns\Model\HasUuid;

/**
 * A question and its answer (HTML), listed on the FAQs page under its categories (or "General"
 * without any) and in the quick help of each page it is assigned to.
 */
class Faq extends Model
{
    use HasLocaleContent;
    use HasTranslations;
    use HasUuid;

    /**
     * @var string
     */
    protected $table = 'genie_faqs';

    /**
     * @var string[]
     */
    protected $fillable = [
        'uuid',
        'question',
        'answer',
        'position',
    ];

    /**
     * @var array<int, string>
     */
    public array $translatable = [
        'question',
        'answer',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'position' => 'integer',
    ];

    public function requiredTranslatables(): array
    {
        return ['question', 'answer'];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(FaqCategory::class, 'genie_faq_category', 'faq_id', 'faq_category_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(FaqPage::class);
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public function scopeOnPage(Builder $query, GeniePage $page): void
    {
        $query->whereHas('pages', fn (Builder $pages) => $pages->where('page', $page->value));
    }

    /**
     * Replace the pages the FAQ is assigned to.
     *
     * @param  list<string>  $pages  {@see GeniePage} values
     */
    public function syncPages(array $pages): void
    {
        $pages = array_values(array_unique($pages));

        $this->pages()->whereNotIn('page', $pages)->delete();

        $existing = $this->pages()->pluck('page')->map(fn ($page) => $page instanceof GeniePage ? $page->value : $page)->all();

        foreach (array_diff($pages, $existing) as $page) {
            $this->pages()->create(['page' => $page]);
        }
    }
}
