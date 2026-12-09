<?php

namespace App\Http\Resources\Admin;

use App\Models\WelcomeModal;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\App;

/**
 * @mixin WelcomeModal
 */
class WelcomeModalResource extends JsonResource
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
            'label' => $this->labelIn(App::getLocale(), 'title'),
            'title' => $translations['title'],
            'content' => $translations['content'],
            'page' => $this->page->value,
            'page_title' => $this->page->title(),
            'views_count' => $this->whenCounted('viewers'),
            'content_locales' => $this->contentLocales(),
        ];
    }
}
