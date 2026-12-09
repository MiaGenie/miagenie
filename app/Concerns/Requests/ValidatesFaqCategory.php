<?php

namespace App\Concerns\Requests;

trait ValidatesFaqCategory
{
    use HandlesLocaleContent;

    /**
     * @return array<string, array{required?: bool, html?: bool, max?: int}>
     */
    protected function contentAttributes(): array
    {
        return [
            'name' => ['required' => true, 'max' => 255],
            'description' => ['max' => 1000],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function faqCategoryRules(): array
    {
        return [
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
