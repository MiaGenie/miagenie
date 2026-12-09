<?php

namespace App\Concerns\Requests;

use App\Concerns\Models\HasLocaleContent;
use App\Support\Translatables;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Forms for content written per locale ({@see HasLocaleContent}).
 *
 * The create form is written in one locale: `locale` plus each attribute's text. The edit form
 * holds every locale at once: each attribute as `{locale: text}`. A blank text (or editor HTML
 * with no text, `<p></p>`) is no translation, and saving it forgets the locale's translation.
 * Plain assignment would write into the admin's own UI locale, so every write names its locale.
 */
trait HandlesLocaleContent
{
    /**
     * The translatable attributes the form writes: `required` ones must all be filled in every
     * locale the record is written in; `html` ones hold editor output.
     *
     * @return array<string, array{required?: bool, html?: bool, max?: int}>
     */
    abstract protected function contentAttributes(): array;

    /**
     * Trim the texts and turn blank ones into null, so validation and storage agree on what is
     * empty.
     */
    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach ($this->contentAttributes() as $attribute => $spec) {
            $value = $this->input($attribute);

            if (is_array($value)) {
                $normalized[$attribute] = array_map(
                    fn (mixed $text) => $this->normalizedText($text, $spec['html'] ?? false),
                    $value
                );
            } elseif ($value !== null) {
                $normalized[$attribute] = $this->normalizedText($value, $spec['html'] ?? false);
            }
        }

        $this->merge($normalized);
    }

    protected function normalizedText(mixed $text, bool $html): mixed
    {
        if (! is_string($text)) {
            return $text;
        }

        $text = trim($text);

        if ($text === '') {
            return null;
        }

        if ($html && preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($text, '<img>'))) === '') {
            return null;
        }

        return $text;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function createContentRules(): array
    {
        $rules = [
            'locale' => ['required', 'string', Rule::in(Translatables::locales())],
        ];

        foreach ($this->contentAttributes() as $attribute => $spec) {
            $rules[$attribute] = array_merge(
                [($spec['required'] ?? false) ? 'required' : 'nullable', 'string'],
                isset($spec['max']) ? ['max:'.$spec['max']] : []
            );
        }

        return $rules;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function editContentRules(): array
    {
        $rules = [];

        foreach ($this->contentAttributes() as $attribute => $spec) {
            $rules[$attribute] = [
                ($spec['required'] ?? false) ? 'required' : 'nullable',
                'array:'.implode(',', Translatables::locales()),
            ];
            $rules["{$attribute}.*"] = array_merge(
                ['nullable', 'string'],
                isset($spec['max']) ? ['max:'.$spec['max']] : []
            );
        }

        return $rules;
    }

    /**
     * The edit form's cross-locale checks: a locale that has any text has every required
     * attribute, and at least one locale is written.
     *
     * @return array<int, callable>
     */
    protected function editContentChecks(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $attributes = array_keys($this->contentAttributes());
                $required = array_keys(array_filter($this->contentAttributes(), fn (array $spec) => $spec['required'] ?? false));
                $written = 0;

                foreach (Translatables::locales() as $locale) {
                    $filled = array_filter($attributes, fn (string $attribute) => filled($this->input("{$attribute}.{$locale}")));

                    if ($filled === []) {
                        continue;
                    }

                    $written++;

                    foreach ($required as $attribute) {
                        if (blank($this->input("{$attribute}.{$locale}"))) {
                            $validator->errors()->add("{$attribute}.{$locale}", __('genie.locale_content_incomplete'));
                        }
                    }
                }

                if ($written === 0) {
                    $validator->errors()->add($required[0] ?? $attributes[0], __('genie.locale_content_required'));
                }
            },
        ];
    }

    /**
     * Write the create form's texts into its locale.
     */
    protected function fillCreatedContent(Model $record): void
    {
        $locale = $this->input('locale');

        foreach (array_keys($this->contentAttributes()) as $attribute) {
            $text = $this->input($attribute);

            if (filled($text)) {
                $record->setTranslation($attribute, $locale, $text);
            }
        }
    }

    /**
     * Write the edit form's texts into every locale, forgetting the blank ones.
     */
    protected function fillEditedContent(Model $record): void
    {
        foreach (array_keys($this->contentAttributes()) as $attribute) {
            foreach (Translatables::locales() as $locale) {
                $text = $this->input("{$attribute}.{$locale}");

                if (filled($text)) {
                    $record->setTranslation($attribute, $locale, $text);
                } else {
                    $record->forgetTranslation($attribute, $locale);
                }
            }
        }
    }
}
