<?php

namespace App\Http\Resources\Admin;

use App\Models\FaqCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

/**
 * @mixin FaqCategory
 */
class FaqCategoryResource extends JsonResource
{
    /**
     * @var string|null
     */
    public static $wrap = null;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $translations = $this->allTranslations();

        return [
            'id' => $this->uuid,
            'label' => $this->labelIn(App::getLocale(), 'name'),
            'name' => $translations['name'],
            'description' => $translations['description'],
            'position' => $this->position,
            'faqs_count' => $this->whenCounted('faqs'),
            'content_locales' => $this->contentLocales(),
        ];
    }
}
