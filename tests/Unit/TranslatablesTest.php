<?php

namespace Tests\Unit;

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\RuleStep;
use App\Models\VersionField;
use App\Models\VersionFieldOption;
use App\Models\VersionFieldSubField;
use App\Models\WelcomeModal;
use App\Support\Translatables;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TranslatablesTest extends TestCase
{
    public function test_every_type_maps_to_a_translatable_model(): void
    {
        $this->assertSame(['field', 'option', 'sub_field', 'step', 'faq', 'faq_category', 'welcome_modal'], Translatables::types());

        $this->assertSame(VersionField::class, Translatables::modelFor('field'));
        $this->assertSame(VersionFieldOption::class, Translatables::modelFor('option'));
        $this->assertSame(VersionFieldSubField::class, Translatables::modelFor('sub_field'));
        $this->assertSame(RuleStep::class, Translatables::modelFor('step'));
        $this->assertSame(Faq::class, Translatables::modelFor('faq'));
        $this->assertSame(FaqCategory::class, Translatables::modelFor('faq_category'));
        $this->assertSame(WelcomeModal::class, Translatables::modelFor('welcome_modal'));
        $this->assertNull(Translatables::modelFor('workspace'));
    }

    public function test_an_unknown_type_is_not_found(): void
    {
        $this->expectException(NotFoundHttpException::class);

        Translatables::resolve('workspace', 'any-uuid');
    }

    public function test_only_declared_attributes_are_translatable(): void
    {
        $field = new VersionField;

        $this->assertTrue(Translatables::isTranslatable($field, 'name'));
        $this->assertFalse(Translatables::isTranslatable($field, 'code_name'));

        $this->expectException(ValidationException::class);

        Translatables::assertAttribute($field, 'code_name');
    }

    public function test_the_source_locale_is_the_configured_default_and_targets_exclude_it(): void
    {
        $this->assertSame('en-GB', Translatables::sourceLocale());

        $targets = Translatables::targetLocales();

        $this->assertNotContains('en-GB', $targets);
        $this->assertContains('pt-PT', $targets);
    }

    public function test_a_list_attribute_is_read_and_reported_as_lists(): void
    {
        $subField = new VersionFieldSubField([
            'enum_values' => ['en-GB' => ['formal', 'casual'], 'pt-PT' => ['formal', 'informal']],
        ]);

        $this->assertTrue(Translatables::isList($subField, 'enum_values'));
        $this->assertFalse(Translatables::isList($subField, 'name'));

        $this->assertSame(['formal', 'casual'], Translatables::sourceOf($subField, 'enum_values'));

        $translations = Translatables::translationsOf($subField, 'enum_values');

        $this->assertSame(['formal', 'informal'], $translations['pt-PT']);
        $this->assertSame([], $translations['es-ES']);
    }

    public function test_a_cleared_list_attribute_is_an_empty_list(): void
    {
        // Spatie reads a cleared translation back as '' — never let that leak out as [''].
        $this->assertSame([], Translatables::sourceOf(new VersionFieldSubField(['enum_values' => ['en-GB' => null]]), 'enum_values'));
        $this->assertSame([], Translatables::sourceOf(new VersionFieldSubField, 'enum_values'));
    }

    public function test_a_text_attribute_is_read_as_a_string(): void
    {
        $field = new VersionField(['name' => ['en-GB' => 'Name']]);

        $this->assertSame('Name', Translatables::sourceOf($field, 'name'));
        $this->assertSame('', Translatables::sourceOf(new VersionField, 'name'));
    }

    public function test_translations_cover_every_target_locale(): void
    {
        $field = new VersionField(['name' => ['en-GB' => 'Name', 'pt-PT' => 'Nome']]);

        $translations = Translatables::translationsOf($field, 'name');

        $this->assertSame(Translatables::targetLocales(), array_keys($translations));
        $this->assertSame('Nome', $translations['pt-PT']);
        $this->assertSame('', $translations['es-ES']);
        $this->assertArrayNotHasKey('en-GB', $translations);
    }

    public function test_only_content_written_per_locale_is_translated_as_a_record(): void
    {
        $this->assertTrue(Translatables::isLocaleContent(Faq::class));
        $this->assertTrue(Translatables::isLocaleContent(new FaqCategory));
        $this->assertTrue(Translatables::isLocaleContent(WelcomeModal::class));
        $this->assertFalse(Translatables::isLocaleContent(VersionField::class));
        $this->assertFalse(Translatables::isLocaleContent(new RuleStep));
    }

    public function test_locales_list_every_configured_locale(): void
    {
        $this->assertSame(['de-DE', 'en-GB', 'es-ES', 'fr-FR', 'it-IT', 'pt-PT'], Translatables::locales());
    }

    public function test_an_edit_page_opens_on_the_asked_locale_else_the_first_written_one(): void
    {
        app()->setLocale('fr-FR');

        $this->assertSame('pt-PT', Translatables::activeLocale('pt-PT', ['en-GB']));
        $this->assertSame('en-GB', Translatables::activeLocale('xx-XX', ['en-GB', 'pt-PT']));
        $this->assertSame('en-GB', Translatables::activeLocale(null, ['en-GB']));
        $this->assertSame('fr-FR', Translatables::activeLocale(null, []));
    }
}
