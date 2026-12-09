<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\WelcomeModal;

/**
 * `genie:import-help-content` loads a help content file by uuid: it creates what is new, skips
 * what exists, and with --force replaces only the file's locales.
 */
class ImportHelpContentTest extends HelpTestCase
{
    private const CATEGORY = '6f1c2a3e-0000-4000-8000-000000000001';

    private const OTHER_CATEGORY = '6f1c2a3e-0000-4000-8000-000000000002';

    private const FAQ = '0b7d0000-0000-4000-8000-000000000001';

    private const WELCOME_MODAL = '9a420000-0000-4000-8000-000000000001';

    /**
     * @var list<string>
     */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    /**
     * @return array<string, mixed>
     */
    private function content(): array
    {
        return [
            'categories' => [
                [
                    'uuid' => self::CATEGORY,
                    'position' => 10,
                    'name' => ['en-GB' => 'Getting started', 'pt-PT' => 'Primeiros passos'],
                    'description' => ['en-GB' => 'The first steps.', 'pt-PT' => 'Os primeiros passos.'],
                ],
                [
                    'uuid' => self::OTHER_CATEGORY,
                    'position' => 20,
                    'name' => ['en-GB' => 'Ideas', 'pt-PT' => 'Ideias'],
                ],
            ],
            'faqs' => [
                [
                    'uuid' => self::FAQ,
                    'position' => 10,
                    'categories' => [self::CATEGORY],
                    'pages' => ['dashboard', 'ideas'],
                    'question' => ['en-GB' => 'Where do I start?', 'pt-PT' => 'Por onde começo?'],
                    'answer' => ['en-GB' => '<p>With the briefing.</p>', 'pt-PT' => '<p>Pelo briefing.</p>'],
                ],
            ],
            'welcome_modals' => [
                [
                    'uuid' => self::WELCOME_MODAL,
                    'page' => 'ideas',
                    'title' => ['en-GB' => 'Your ideas', 'pt-PT' => 'As suas ideias'],
                    'content' => ['en-GB' => '<p>Hello.</p>', 'pt-PT' => '<p>Olá.</p>'],
                ],
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function file(array $content): string
    {
        $file = tempnam(sys_get_temp_dir(), 'help-content-');
        file_put_contents($file, json_encode($content, JSON_UNESCAPED_UNICODE));
        $this->files[] = $file;

        return $file;
    }

    public function test_it_creates_every_record_with_its_translations_and_relations(): void
    {
        $this->artisan('genie:import-help-content', ['path' => $this->file($this->content())])
            ->expectsTable(['Record', 'Created', 'Updated', 'Skipped'], [
                ['FAQ categories', 2, 0, 0],
                ['FAQs', 1, 0, 0],
                ['Welcome modals', 1, 0, 0],
            ])
            ->assertSuccessful();

        $category = FaqCategory::findByUuid(self::CATEGORY);
        $this->assertSame(10, $category->position);
        $this->assertSame(['en-GB' => 'Getting started', 'pt-PT' => 'Primeiros passos'], $category->getTranslations('name'));
        $this->assertSame(['en-GB' => 'The first steps.', 'pt-PT' => 'Os primeiros passos.'], $category->getTranslations('description'));
        $this->assertSame([], FaqCategory::findByUuid(self::OTHER_CATEGORY)->getTranslations('description'));

        $faq = Faq::findByUuid(self::FAQ);
        $this->assertSame(10, $faq->position);
        $this->assertSame(['en-GB' => 'Where do I start?', 'pt-PT' => 'Por onde começo?'], $faq->getTranslations('question'));
        $this->assertSame(['en-GB' => '<p>With the briefing.</p>', 'pt-PT' => '<p>Pelo briefing.</p>'], $faq->getTranslations('answer'));
        $this->assertSame([self::CATEGORY], $faq->categories->pluck('uuid')->all());
        $this->assertEqualsCanonicalizing([GeniePage::DASHBOARD, GeniePage::IDEAS], $faq->pages->pluck('page')->all());

        $welcomeModal = WelcomeModal::findByUuid(self::WELCOME_MODAL);
        $this->assertSame(GeniePage::IDEAS, $welcomeModal->page);
        $this->assertSame(['en-GB' => 'Your ideas', 'pt-PT' => 'As suas ideias'], $welcomeModal->getTranslations('title'));
        $this->assertSame(['en-GB' => '<p>Hello.</p>', 'pt-PT' => '<p>Olá.</p>'], $welcomeModal->getTranslations('content'));
    }

    public function test_a_second_run_skips_existing_records_and_keeps_admin_edits(): void
    {
        $file = $this->file($this->content());
        $this->artisan('genie:import-help-content', ['path' => $file])->assertSuccessful();

        $faq = Faq::findByUuid(self::FAQ);
        $faq->setTranslation('question', 'en-GB', 'Edited by an admin');
        $faq->save();
        $faq->syncPages([GeniePage::METRICS->value]);

        $this->artisan('genie:import-help-content', ['path' => $file])
            ->expectsTable(['Record', 'Created', 'Updated', 'Skipped'], [
                ['FAQ categories', 0, 0, 2],
                ['FAQs', 0, 0, 1],
                ['Welcome modals', 0, 0, 1],
            ])
            ->assertSuccessful();

        $faq->refresh();
        $this->assertSame('Edited by an admin', $faq->getTranslation('question', 'en-GB'));
        $this->assertSame([GeniePage::METRICS], $faq->pages->pluck('page')->all());
        $this->assertSame(2, FaqCategory::count());
        $this->assertSame(1, Faq::count());
        $this->assertSame(1, WelcomeModal::count());
    }

    public function test_force_replaces_the_files_locales_and_keeps_the_others(): void
    {
        $this->artisan('genie:import-help-content', ['path' => $this->file($this->content())])->assertSuccessful();

        $faq = Faq::findByUuid(self::FAQ);
        $faq->setTranslation('question', 'en-GB', 'Edited by an admin');
        $faq->setTranslation('question', 'de-DE', 'Wo fange ich an?');
        $faq->setTranslation('answer', 'de-DE', '<p>Mit dem Briefing.</p>');
        $faq->save();

        $welcomeModal = WelcomeModal::findByUuid(self::WELCOME_MODAL);
        $welcomeModal->setTranslation('title', 'fr-FR', 'Vos idées');
        $welcomeModal->save();

        $content = $this->content();
        $content['faqs'][0]['position'] = 30;
        $content['faqs'][0]['question']['pt-PT'] = 'Por onde devo começar?';

        $this->artisan('genie:import-help-content', ['path' => $this->file($content), '--force' => true])
            ->expectsTable(['Record', 'Created', 'Updated', 'Skipped'], [
                ['FAQ categories', 0, 2, 0],
                ['FAQs', 0, 1, 0],
                ['Welcome modals', 0, 1, 0],
            ])
            ->assertSuccessful();

        $faq->refresh();
        $this->assertSame(30, $faq->position);
        $this->assertSame(
            ['en-GB' => 'Where do I start?', 'pt-PT' => 'Por onde devo começar?', 'de-DE' => 'Wo fange ich an?'],
            $faq->getTranslations('question')
        );
        $this->assertSame('<p>Mit dem Briefing.</p>', $faq->getTranslation('answer', 'de-DE'));
        $this->assertSame('Vos idées', $welcomeModal->refresh()->getTranslation('title', 'fr-FR'));
    }

    public function test_force_syncs_the_categories_and_pages_from_the_file(): void
    {
        $this->artisan('genie:import-help-content', ['path' => $this->file($this->content())])->assertSuccessful();

        $content = $this->content();
        $content['faqs'][0]['categories'] = [self::OTHER_CATEGORY];
        $content['faqs'][0]['pages'] = ['ideas', 'idea_editor'];

        $this->artisan('genie:import-help-content', ['path' => $this->file($content), '--force' => true])->assertSuccessful();

        $faq = Faq::findByUuid(self::FAQ);
        $this->assertSame([self::OTHER_CATEGORY], $faq->categories->pluck('uuid')->all());
        $this->assertEqualsCanonicalizing([GeniePage::IDEAS, GeniePage::IDEA_EDITOR], $faq->pages->pluck('page')->all());
    }

    public function test_an_unknown_category_fails_and_writes_nothing(): void
    {
        $content = $this->content();
        $content['faqs'][0]['categories'] = ['ffffffff-0000-4000-8000-000000000000'];

        $this->artisan('genie:import-help-content', ['path' => $this->file($content)])
            ->expectsOutputToContain('unknown category')
            ->assertFailed();

        $this->assertSame(0, FaqCategory::count());
        $this->assertSame(0, Faq::count());
        $this->assertSame(0, WelcomeModal::count());
    }

    public function test_a_missing_file_fails(): void
    {
        $this->artisan('genie:import-help-content', ['path' => '/nowhere/help-content.json'])
            ->expectsOutputToContain('File not found')
            ->assertFailed();
    }
}
