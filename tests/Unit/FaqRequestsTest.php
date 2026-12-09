<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Http\Requests\Admin\StoreFaq;
use App\Http\Requests\Admin\UpdateFaq;
use App\Models\Faq;
use Illuminate\Support\Facades\App;
use Illuminate\Validation\ValidationException;

/**
 * The FAQ forms: created in one chosen locale, edited in every locale at once.
 */
class FaqRequestsTest extends HelpTestCase
{
    /**
     * @param  array<string, mixed>  $input
     */
    protected function store(array $input): Faq
    {
        return $this->formRequest(StoreFaq::class, 'POST', $input)->handle();
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function update(Faq $faq, array $input): Faq
    {
        return $this->formRequest(UpdateFaq::class, 'PUT', $input, ['faq' => $faq->uuid])->handle();
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, list<string>>
     */
    protected function errors(callable $submit): array
    {
        try {
            $submit();
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        $this->fail('The form was accepted.');
    }

    /**
     * Each locale's texts as the edit form sends them, empty where not given.
     *
     * @param  array<string, string>  $texts
     * @return array<string, string|null>
     */
    protected function locales(array $texts): array
    {
        return array_merge(array_fill_keys(['de-DE', 'en-GB', 'es-ES', 'fr-FR', 'it-IT', 'pt-PT'], null), $texts);
    }

    public function test_a_faq_is_created_in_the_chosen_locale_only(): void
    {
        App::setLocale('en-GB');

        $faq = $this->store([
            'locale' => 'pt-PT',
            'question' => '  Como começo? ',
            'answer' => '<p>Crie um briefing.</p>',
        ]);

        $this->assertSame(['pt-PT'], $faq->contentLocales());
        $this->assertSame('Como começo?', $faq->translationIn('question', 'pt-PT'));
        $this->assertSame('', $faq->translationIn('question', 'en-GB'));
    }

    public function test_a_created_faq_goes_last_unless_ordered(): void
    {
        $this->faq(['en-GB' => 'First'], ['en-GB' => '<p>1</p>'], position: 4);

        $last = $this->store(['locale' => 'en-GB', 'question' => 'Second', 'answer' => '<p>2</p>']);
        $ordered = $this->store(['locale' => 'en-GB', 'question' => 'Third', 'answer' => '<p>3</p>', 'position' => 1]);

        $this->assertSame(5, $last->position);
        $this->assertSame(1, $ordered->position);
    }

    public function test_a_created_faq_needs_a_known_locale_a_question_and_an_answer(): void
    {
        $errors = $this->errors(fn () => $this->store(['locale' => 'xx-XX', 'question' => '', 'answer' => '<p></p>']));

        $this->assertArrayHasKey('locale', $errors);
        $this->assertArrayHasKey('question', $errors);
        $this->assertArrayHasKey('answer', $errors);
    }

    public function test_categories_and_pages_are_kept(): void
    {
        $category = $this->category(['en-GB' => 'Getting started']);

        $faq = $this->store([
            'locale' => 'en-GB',
            'question' => 'How do I start?',
            'answer' => '<p>Create a briefing.</p>',
            'categories' => [$category->uuid],
            'pages' => [GeniePage::IDEAS->value, GeniePage::DASHBOARD->value],
        ]);

        $this->assertSame([$category->id], $faq->categories()->pluck('id')->all());
        $this->assertEqualsCanonicalizing(
            [GeniePage::IDEAS, GeniePage::DASHBOARD],
            $faq->pages()->get()->pluck('page')->all()
        );
    }

    public function test_unknown_categories_and_pages_are_refused(): void
    {
        $errors = $this->errors(fn () => $this->store([
            'locale' => 'en-GB',
            'question' => 'How do I start?',
            'answer' => '<p>Create a briefing.</p>',
            'categories' => ['not-a-category'],
            'pages' => ['calendar'],
        ]));

        $this->assertArrayHasKey('categories.0', $errors);
        $this->assertArrayHasKey('pages.0', $errors);
    }

    public function test_an_edit_writes_every_locale_and_forgets_the_cleared_ones(): void
    {
        $faq = $this->faq(
            ['en-GB' => 'How do I start?', 'pt-PT' => 'Como começo?'],
            ['en-GB' => '<p>Create a briefing.</p>', 'pt-PT' => '<p>Crie um briefing.</p>'],
            [GeniePage::IDEAS]
        );

        $faq = $this->update($faq, [
            'question' => $this->locales(['en-GB' => 'How do I begin?', 'es-ES' => '¿Cómo empiezo?']),
            'answer' => $this->locales(['en-GB' => '<p>Write a briefing.</p>', 'es-ES' => '<p>Cree un briefing.</p>', 'pt-PT' => '<p></p>']),
            'pages' => [GeniePage::METRICS->value],
        ]);

        $this->assertSame(['en-GB', 'es-ES'], $faq->contentLocales());
        $this->assertSame('How do I begin?', $faq->translationIn('question', 'en-GB'));
        $this->assertArrayNotHasKey('pt-PT', $faq->getTranslations('question'));
        $this->assertArrayNotHasKey('pt-PT', $faq->getTranslations('answer'));
        $this->assertSame([GeniePage::METRICS], $faq->pages()->get()->pluck('page')->all());
    }

    public function test_a_locale_with_a_question_needs_its_answer(): void
    {
        $faq = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>Create a briefing.</p>']);

        $errors = $this->errors(fn () => $this->update($faq, [
            'question' => $this->locales(['en-GB' => 'How do I start?', 'pt-PT' => 'Como começo?']),
            'answer' => $this->locales(['en-GB' => '<p>Create a briefing.</p>', 'pt-PT' => '<p> &nbsp;</p>']),
        ]));

        $this->assertSame(['answer.pt-PT'], array_keys($errors));
    }

    public function test_an_edit_keeps_at_least_one_locale(): void
    {
        $faq = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>Create a briefing.</p>']);

        $errors = $this->errors(fn () => $this->update($faq, [
            'question' => $this->locales([]),
            'answer' => $this->locales([]),
        ]));

        $this->assertArrayHasKey('question', $errors);
    }

    public function test_an_edit_refuses_unknown_locales(): void
    {
        $faq = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>Create a briefing.</p>']);

        $errors = $this->errors(fn () => $this->update($faq, [
            'question' => $this->locales(['en-GB' => 'How do I start?', 'xx-XX' => 'Hm?']),
            'answer' => $this->locales(['en-GB' => '<p>Create a briefing.</p>']),
        ]));

        $this->assertArrayHasKey('question', $errors);
    }

    public function test_an_image_only_answer_is_not_blank(): void
    {
        $faq = $this->store(['locale' => 'en-GB', 'question' => 'What does it look like?', 'answer' => '<p><img src="/a.png"></p>']);

        $this->assertSame(['en-GB'], $faq->contentLocales());
    }
}
