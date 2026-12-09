<?php

namespace App\Http\Resources\Admin;

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\FaqPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

/**
 * @mixin Faq
 */
class FaqResource extends JsonResource
{
    /**
     * @var string|null
     */
    public static $wrap = null;

    /**
     * Every translation of the question and answer (the edit form's locale tabs), a label in
     * the admin's locale for lists, and the locales the FAQ is written in.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = App::getLocale();
        $translations = $this->allTranslations();

        return [
            'id' => $this->uuid,
            'label' => $this->labelIn($locale, 'question'),
            'question' => $translations['question'],
            'answer' => $translations['answer'],
            'position' => $this->position,
            'categories' => $this->whenLoaded('categories', fn () => $this->categories
                ->map(fn (FaqCategory $category) => ['id' => $category->uuid, 'name' => $category->labelIn($locale, 'name')])
                ->values()
                ->all()),
            'pages' => $this->whenLoaded('pages', fn () => $this->pages
                ->map(fn (FaqPage $page) => ['value' => $page->page->value, 'title' => $page->page->title()])
                ->values()
                ->all()),
            'content_locales' => $this->contentLocales(),
        ];
    }
}
