<?php

namespace App\Http\Requests\Admin;

use App\Ai\Translation\Translator;
use App\Concerns\Models\HasLocaleContent;
use App\Support\Translatables;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Translate every translatable attribute of a record written in any locale
 * ({@see HasLocaleContent}) from one locale into others, in one prompt.
 *
 * The edit page asks for this in two ways: "translate to" (the active locale tab into all or one
 * other locale) and "translate from" (another locale into the active tab); both are `from` + `to`.
 */
class TranslateRecord extends FormRequest
{
    public function rules(): array
    {
        return [
            'from' => ['required', 'string', Rule::in(Translatables::locales())],
            'to' => ['required', 'array', 'min:1'],
            'to.*' => ['required', 'string', 'distinct', 'different:from', Rule::in(Translatables::locales())],
        ];
    }

    /**
     * The record, or a 404 when the type is unknown or its model is not written per locale.
     */
    public function record(): Model
    {
        $model = Translatables::modelFor((string) $this->route('type'));

        abort_unless($model !== null && Translatables::isLocaleContent($model), 404);

        return $model::firstOrFailByUuid($this->route('record'));
    }

    /**
     * Translate the saved text in `from` into each locale in `to` and store it, replacing what
     * those locales held: an attribute left empty in `from` is cleared in them too.
     *
     * The source is always what is saved, never what a form holds: the editor only offers
     * translation while its form is clean, so the two are the same by construction.
     *
     * @return array<string, array<string, string>> the record's translations after the write
     *
     * @throws ValidationException when the record is not written in `from`
     */
    public function handle(Translator $translator): array
    {
        $record = $this->record();
        $from = $this->input('from');

        if (! $record->hasContentIn($from)) {
            throw ValidationException::withMessages([
                'from' => __('genie.translation_source_empty'),
            ]);
        }

        $attributes = array_values(array_filter(
            $record->getTranslatableAttributes(),
            fn (string $attribute) => filled($record->translationIn($attribute, $from))
        ));

        $translations = $translator->translateMany(
            array_map(fn (string $attribute) => $record->translationIn($attribute, $from), $attributes),
            $from,
            $this->input('to')
        );

        foreach ($translations as $locale => $texts) {
            foreach ($record->getTranslatableAttributes() as $attribute) {
                $index = array_search($attribute, $attributes, true);

                if ($index === false) {
                    $record->forgetTranslation($attribute, $locale);
                } else {
                    $record->setTranslation($attribute, $locale, $texts[$index]);
                }
            }
        }

        $record->save();

        return $record->allTranslations();
    }
}
