<?php

namespace App\Concerns\Requests;

use App\Enums\GeniePage;
use Illuminate\Validation\Rule;

trait ValidatesWelcomeModal
{
    use HandlesLocaleContent;

    /**
     * @return array<string, array{required?: bool, html?: bool, max?: int}>
     */
    protected function contentAttributes(): array
    {
        return [
            'title' => ['required' => true, 'max' => 255],
            'content' => ['required' => true, 'html' => true, 'max' => 20000],
        ];
    }

    /**
     * A page has at most one welcome modal.
     *
     * @return array<string, array<int, mixed>>
     */
    protected function welcomeModalRules(?int $ignoreId = null): array
    {
        return [
            'page' => [
                'required',
                'string',
                Rule::enum(GeniePage::class),
                Rule::unique('genie_welcome_modals', 'page')->ignore($ignoreId),
            ],
        ];
    }
}
