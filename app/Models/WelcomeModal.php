<?php

namespace App\Models;

use App\Concerns\Models\HasLocaleContent;
use App\Concerns\Models\HasTranslations;
use App\Enums\GeniePage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Inovector\Mixpost\Concerns\Model\HasUuid;

/**
 * The modal a page opens the first time a user visits it; each page has at most one. Users who
 * closed it (or dismissed every modal at once) are kept in `genie_welcome_modal_views`.
 */
class WelcomeModal extends Model
{
    use HasLocaleContent;
    use HasTranslations;
    use HasUuid;

    /**
     * @var string
     */
    protected $table = 'genie_welcome_modals';

    /**
     * @var string[]
     */
    protected $fillable = [
        'uuid',
        'title',
        'content',
        'page',
    ];

    /**
     * @var array<int, string>
     */
    public array $translatable = [
        'title',
        'content',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'page' => GeniePage::class,
    ];

    public function requiredTranslatables(): array
    {
        return ['title', 'content'];
    }

    public function viewers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'genie_welcome_modal_views', 'welcome_modal_id', 'user_id')
            ->withPivot('viewed_at');
    }

    public function scopeUnseenBy(Builder $query, int $userId): void
    {
        $query->whereDoesntHave('viewers', fn (Builder $viewers) => $viewers->whereKey($userId));
    }

    public function markViewedBy(int $userId): void
    {
        $this->viewers()->syncWithoutDetaching([$userId => ['viewed_at' => now()]]);
    }
}
