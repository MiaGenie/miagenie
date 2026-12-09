<?php

namespace App\Concerns\Models;

use App\Support\Translatables;
use Illuminate\Database\Eloquent\Builder;
use Inovector\Mixpost\Util;

/**
 * Content that is written per locale, in any locale: a record counts as written in a locale when
 * every attribute of {@see requiredTranslatables()} has a translation there. Users only see a
 * record in their own locale; nothing falls back.
 *
 * Use with {@see HasTranslations}.
 */
trait HasLocaleContent
{
    /**
     * The translatable attributes a locale must have for the record to count as written in it.
     *
     * @return list<string>
     */
    abstract public function requiredTranslatables(): array;

    /**
     * The translation stored for the locale, without falling back to another locale.
     */
    public function translationIn(string $attribute, string $locale): string
    {
        return (string) $this->getTranslation($attribute, $locale, false);
    }

    /**
     * The attribute in the locale, else in the default locale, else in the first locale that has
     * it. For labels (admin lists, category names), never for content users read.
     */
    public function labelIn(string $locale, string $attribute): string
    {
        foreach ([$locale, (string) Util::config('default_locale')] as $candidate) {
            $text = $this->translationIn($attribute, $candidate);

            if (filled($text)) {
                return $text;
            }
        }

        foreach ($this->getTranslations($attribute) as $translation) {
            if (filled($translation)) {
                return (string) $translation;
            }
        }

        return '';
    }

    public function hasContentIn(string $locale): bool
    {
        foreach ($this->requiredTranslatables() as $attribute) {
            if (blank($this->translationIn($attribute, $locale))) {
                return false;
            }
        }

        return true;
    }

    /**
     * The configured locales the record is written in, in their configured order.
     *
     * @return list<string>
     */
    public function contentLocales(): array
    {
        return array_values(array_filter(
            Translatables::locales(),
            fn (string $locale) => $this->hasContentIn($locale)
        ));
    }

    /**
     * Every translatable attribute's translations, keyed by attribute then locale.
     *
     * @return array<string, array<string, string>>
     */
    public function allTranslations(): array
    {
        $translations = [];

        foreach ($this->getTranslatableAttributes() as $attribute) {
            foreach (Translatables::locales() as $locale) {
                $translations[$attribute][$locale] = $this->translationIn($attribute, $locale);
            }
        }

        return $translations;
    }

    /**
     * Records that have a translation of every required attribute in the locale.
     */
    public function scopeWithContentIn(Builder $query, string $locale): void
    {
        foreach ($this->requiredTranslatables() as $attribute) {
            $query->whereLocale($attribute, $locale);
        }
    }
}
