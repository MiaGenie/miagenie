<?php

namespace App\Models;

use App\Enums\GeniePage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A page whose quick help lists the FAQ.
 */
class FaqPage extends Model
{
    /**
     * @var string
     */
    protected $table = 'genie_faq_pages';

    /**
     * @var bool
     */
    public $timestamps = false;

    /**
     * @var string[]
     */
    protected $fillable = [
        'faq_id',
        'page',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'page' => GeniePage::class,
    ];

    public function faq(): BelongsTo
    {
        return $this->belongsTo(Faq::class);
    }
}
