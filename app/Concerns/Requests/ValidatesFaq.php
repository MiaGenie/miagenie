<?php

namespace App\Concerns\Requests;

use App\Enums\GeniePage;
use App\Models\Faq;
use App\Models\FaqCategory;
use Illuminate\Validation\Rule;

trait ValidatesFaq
{
    use HandlesLocaleContent;

    /**
     * @return array<string, array{required?: bool, html?: bool, max?: int}>
     */
    protected function contentAttributes(): array
    {
        return [
            'question' => ['required' => true, 'max' => 500],
            'answer' => ['required' => true, 'html' => true, 'max' => 20000],
        ];
    }

    /**
     * Categories are sent as uuids, pages as {@see GeniePage} values; neither is required.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function faqRules(): array
    {
        return [
            'categories' => ['nullable', 'array'],
            'categories.*' => ['required', 'string', 'distinct', Rule::exists('genie_faq_categories', 'uuid')],
            'pages' => ['nullable', 'array'],
            'pages.*' => ['required', 'string', 'distinct', Rule::enum(GeniePage::class)],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }

    protected function syncFaqRelations(Faq $faq): void
    {
        $faq->categories()->sync(
            FaqCategory::query()->whereIn('uuid', (array) $this->input('categories', []))->pluck('id')->all()
        );

        $faq->syncPages((array) $this->input('pages', []));
    }
}
