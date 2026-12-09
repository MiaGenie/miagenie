<?php

namespace Tests\Unit;

use App\Ai\Translation\Translator;
use App\Http\Requests\Admin\TranslateRecord;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Whole-record translation of content written in any locale: every attribute that has text in
 * `from` goes through one translation call and replaces what the target locales held.
 */
class TranslateRecordTest extends HelpTestCase
{
    /**
     * @var array<int, array{texts: list<string>, from: string, to: list<string>}>
     */
    protected array $calls = [];

    protected function translator(): Translator
    {
        $calls = &$this->calls;

        return new class($calls) extends Translator
        {
            /**
             * @param  array<int, array{texts: list<string>, from: string, to: list<string>}>  $calls
             */
            public function __construct(protected array &$calls)
            {
                parent::__construct();
            }

            public function translateMany(array $texts, string $from, array $to): array
            {
                $this->calls[] = ['texts' => $texts, 'from' => $from, 'to' => $to];

                $translations = [];

                foreach ($to as $locale) {
                    $translations[$locale] = array_map(fn (string $text) => "[{$locale}] {$text}", $texts);
                }

                return $translations;
            }
        };
    }

    /**
     * @param  array<string, mixed>  $input
     */
    protected function translate(string $type, string $uuid, array $input): array
    {
        $request = $this->formRequest(TranslateRecord::class, 'POST', $input, ['type' => $type, 'record' => $uuid]);

        return $request->handle($this->translator());
    }

    public function test_the_active_locale_is_translated_into_every_other_locale_in_one_call(): void
    {
        $faq = $this->faq(['pt-PT' => 'Como começo?'], ['pt-PT' => '<p>Crie um briefing.</p>']);

        $translations = $this->translate('faq', $faq->uuid, ['from' => 'pt-PT', 'to' => ['en-GB', 'es-ES']]);

        $this->assertCount(1, $this->calls);
        $this->assertSame(['Como começo?', '<p>Crie um briefing.</p>'], $this->calls[0]['texts']);
        $this->assertSame('pt-PT', $this->calls[0]['from']);
        $this->assertSame('[en-GB] Como começo?', $translations['question']['en-GB']);
        $this->assertSame('[es-ES] <p>Crie um briefing.</p>', $translations['answer']['es-ES']);
        $this->assertSame('', $translations['question']['fr-FR']);

        $faq->refresh();
        $this->assertSame(['en-GB', 'es-ES', 'pt-PT'], $faq->contentLocales());
    }

    public function test_a_locale_is_filled_from_another_one_and_its_old_text_replaced(): void
    {
        $faq = $this->faq(
            ['en-GB' => 'How do I start?', 'pt-PT' => 'Pergunta antiga'],
            ['en-GB' => '<p>Create a briefing.</p>', 'pt-PT' => '<p>Resposta antiga</p>']
        );

        $translations = $this->translate('faq', $faq->uuid, ['from' => 'en-GB', 'to' => ['pt-PT']]);

        $this->assertSame('[pt-PT] How do I start?', $translations['question']['pt-PT']);
        $this->assertSame('How do I start?', $translations['question']['en-GB']);
    }

    public function test_an_optional_attribute_empty_in_the_source_is_cleared_in_the_targets(): void
    {
        $category = $this->category(['en-GB' => 'Getting started', 'pt-PT' => 'Primeiros passos'], ['pt-PT' => 'Descrição antiga']);

        $translations = $this->translate('faq_category', $category->uuid, ['from' => 'en-GB', 'to' => ['pt-PT']]);

        $this->assertSame(['Getting started'], $this->calls[0]['texts']);
        $this->assertSame('[pt-PT] Getting started', $translations['name']['pt-PT']);
        $this->assertSame('', $translations['description']['pt-PT']);
    }

    public function test_a_source_without_content_is_refused(): void
    {
        $faq = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>Create a briefing.</p>']);

        try {
            $this->translate('faq', $faq->uuid, ['from' => 'pt-PT', 'to' => ['en-GB']]);
            $this->fail('A source locale without content was translated.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('from', $exception->errors());
        }

        $this->assertSame([], $this->calls);
    }

    public function test_the_source_cannot_be_a_target_or_unknown(): void
    {
        $faq = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>Create a briefing.</p>']);

        foreach ([
            ['from' => 'en-GB', 'to' => ['en-GB']],
            ['from' => 'en-GB', 'to' => ['xx-XX']],
            ['from' => 'xx-XX', 'to' => ['pt-PT']],
            ['from' => 'en-GB', 'to' => []],
        ] as $input) {
            try {
                $this->translate('faq', $faq->uuid, $input);
                $this->fail('Invalid locales were accepted: '.json_encode($input));
            } catch (ValidationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame([], $this->calls);
    }

    public function test_models_translated_attribute_by_attribute_are_not_translated_as_records(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->formRequest(TranslateRecord::class, 'POST', ['from' => 'en-GB', 'to' => ['pt-PT']], ['type' => 'field', 'record' => 'any'])
            ->record();
    }
}
