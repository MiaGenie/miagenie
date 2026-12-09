<?php

namespace App\Support;

use App\Concerns\Models\HasLocaleContent;
use App\Http\Requests\Admin\TranslateRecord;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\RuleStep;
use App\Models\VersionField;
use App\Models\VersionFieldOption;
use App\Models\VersionFieldSubField;
use App\Models\WelcomeModal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Util;

/**
 * The models whose translatable attributes the admin can translate inline.
 *
 * The translation endpoints address a record as `{type}/{uuid}/{attribute}`; this map is what
 * turns the type into a model, so adding a translatable model is one more entry here.
 *
 * Models with {@see HasLocaleContent} (FAQs, FAQ categories, welcome modals) are written in any
 * locale and translated as a whole record from any locale, through `{type}/{uuid}`
 * ({@see TranslateRecord}); the rest translate one attribute at a time
 * from the default locale.
 */
final class Translatables
{
    /**
     * @var array<string, class-string<Model>>
     */
    private const TYPES = [
        'field' => VersionField::class,
        'option' => VersionFieldOption::class,
        'sub_field' => VersionFieldSubField::class,
        'step' => RuleStep::class,
        'faq' => Faq::class,
        'faq_category' => FaqCategory::class,
        'welcome_modal' => WelcomeModal::class,
    ];

    /**
     * @return list<string>
     */
    public static function types(): array
    {
        return array_keys(self::TYPES);
    }

    /**
     * @return class-string<Model>|null
     */
    public static function modelFor(string $type): ?string
    {
        return self::TYPES[$type] ?? null;
    }

    /**
     * The record a type and uuid point at, or a 404 for an unknown type or record.
     */
    public static function resolve(string $type, string $uuid): Model
    {
        $model = self::modelFor($type);

        abort_unless($model !== null, 404);

        return $model::firstOrFailByUuid($uuid);
    }

    /**
     * Whether the model's content is written in any locale and translated as a whole record
     * ({@see HasLocaleContent}), rather than written in the default locale attribute by attribute.
     *
     * @param  Model|class-string<Model>  $model
     */
    public static function isLocaleContent(Model|string $model): bool
    {
        return in_array(HasLocaleContent::class, class_uses_recursive($model), true);
    }

    /**
     * Whether the model declares the attribute as translatable.
     */
    public static function isTranslatable(Model $model, string $attribute): bool
    {
        return in_array($attribute, (array) ($model->translatable ?? []), true);
    }

    /**
     * @throws ValidationException when the attribute is not translatable on that model
     */
    public static function assertAttribute(Model $model, string $attribute): void
    {
        if (! self::isTranslatable($model, $attribute)) {
            throw ValidationException::withMessages([
                'attribute' => __('genie.translation_attribute_invalid', ['attribute' => $attribute]),
            ]);
        }
    }

    /**
     * Whether the attribute holds a list of texts (translated by position) rather than one text.
     */
    public static function isList(Model $model, string $attribute): bool
    {
        return in_array($attribute, (array) ($model->translatableLists ?? []), true);
    }

    /**
     * The attribute's text in the source locale — a list of strings for a list attribute.
     *
     * @return string|list<string>
     */
    public static function sourceOf(Model $model, string $attribute): string|array
    {
        $source = $model->getTranslation($attribute, self::sourceLocale(), false);

        return self::isList($model, $attribute)
            ? array_values(array_map('strval', (array) ($source ?: [])))
            : (string) $source;
    }

    /**
     * The locale the admin writes content in; every other locale is a translation of it.
     */
    public static function sourceLocale(): string
    {
        return (string) Util::config('default_locale');
    }

    /**
     * Every configured locale, in its long form.
     *
     * @return list<string>
     */
    public static function locales(): array
    {
        return array_values(array_column((array) Util::config('locales'), 'long'));
    }

    /**
     * The locale tab a per-locale edit page opens on: the one asked for (after a create), else
     * the first locale the record is written in, else the admin's own.
     *
     * @param  list<string>  $contentLocales
     */
    public static function activeLocale(mixed $asked, array $contentLocales): string
    {
        if (is_string($asked) && in_array($asked, self::locales(), true)) {
            return $asked;
        }

        return $contentLocales[0] ?? App::getLocale();
    }

    /**
     * The configured locales other than the source, in their long form.
     *
     * @return list<string>
     */
    public static function targetLocales(): array
    {
        return array_values(array_filter(
            self::locales(),
            fn (string $locale) => $locale !== self::sourceLocale()
        ));
    }

    /**
     * The attribute's translation for every target locale, empty where there is none: an empty
     * string for a text, an empty list for a list attribute.
     *
     * @return array<string, string|list<string>>
     */
    public static function translationsOf(Model $model, string $attribute): array
    {
        $stored = $model->getTranslations($attribute);
        $isList = self::isList($model, $attribute);

        $translations = [];

        foreach (self::targetLocales() as $locale) {
            $translations[$locale] = $isList
                ? array_values(array_map('strval', (array) ($stored[$locale] ?? [])))
                : (string) ($stored[$locale] ?? '');
        }

        return $translations;
    }
}
