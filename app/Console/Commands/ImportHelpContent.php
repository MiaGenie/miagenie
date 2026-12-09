<?php

namespace App\Console\Commands;

use App\Enums\GeniePage;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\WelcomeModal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;
use ValueError;

/**
 * Loads FAQ categories, FAQs and welcome modals from a help content file
 * (by default `docs/tmp/help-content.json`, which is not committed), matching records by uuid.
 *
 * A record that already exists is left alone unless `--force` is given; then the file's locales
 * replace the stored ones and every other locale is kept, so translations added in the admin
 * survive a re-run. Nothing checks the content itself.
 */
#[Signature('genie:import-help-content
    {path=docs/tmp/help-content.json : The help content file, absolute or relative to the project root}
    {--force : Overwrite the file\'s locales, position and relations on records that already exist}')]
#[Description('Load the FAQ categories, FAQs and welcome modals of a help content file')]
class ImportHelpContent extends Command
{
    /**
     * @var array<string, array{created: int, updated: int, skipped: int}>
     */
    private array $counts = [];

    public function handle(): int
    {
        $this->counts = array_fill_keys(
            ['FAQ categories', 'FAQs', 'Welcome modals'],
            ['created' => 0, 'updated' => 0, 'skipped' => 0],
        );

        $path = (string) $this->argument('path');
        $file = str_starts_with($path, DIRECTORY_SEPARATOR) ? $path : base_path($path);

        if (! is_file($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        try {
            $content = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

            DB::transaction(function () use ($content) {
                foreach ($content['categories'] ?? [] as $row) {
                    $this->importCategory($row);
                }

                foreach ($content['faqs'] ?? [] as $row) {
                    $this->importFaq($row);
                }

                foreach ($content['welcome_modals'] ?? [] as $row) {
                    $this->importWelcomeModal($row);
                }
            });
        } catch (JsonException|InvalidArgumentException|ValueError $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->table(
            ['Record', 'Created', 'Updated', 'Skipped'],
            array_map(
                fn (string $type, array $counts) => [$type, $counts['created'], $counts['updated'], $counts['skipped']],
                array_keys($this->counts),
                $this->counts,
            ),
        );

        return self::SUCCESS;
    }

    /**
     * @param  array{uuid: string, position?: int, name: array<string, string>, description?: array<string, string>}  $row
     */
    private function importCategory(array $row): void
    {
        $this->write('FAQ categories', FaqCategory::class, $row, function (FaqCategory $category) use ($row) {
            $category->position = (int) ($row['position'] ?? 0);
            $this->translate($category, 'name', $row['name']);
            $this->translate($category, 'description', $row['description'] ?? []);
        });
    }

    /**
     * @param  array{uuid: string, position?: int, categories?: list<string>, pages?: list<string>, question: array<string, string>, answer: array<string, string>}  $row
     */
    private function importFaq(array $row): void
    {
        $faq = $this->write('FAQs', Faq::class, $row, function (Faq $faq) use ($row) {
            $faq->position = (int) ($row['position'] ?? 0);
            $this->translate($faq, 'question', $row['question']);
            $this->translate($faq, 'answer', $row['answer']);
        });

        if ($faq === null) {
            return;
        }

        $faq->categories()->sync($this->categoryIds($row['uuid'], $row['categories'] ?? []));
        $faq->syncPages(array_map(fn (string $page) => GeniePage::from($page)->value, $row['pages'] ?? []));
    }

    /**
     * @param  array{uuid: string, page: string, title: array<string, string>, content: array<string, string>}  $row
     */
    private function importWelcomeModal(array $row): void
    {
        $this->write('Welcome modals', WelcomeModal::class, $row, function (WelcomeModal $welcomeModal) use ($row) {
            $welcomeModal->page = GeniePage::from($row['page']);
            $this->translate($welcomeModal, 'title', $row['title']);
            $this->translate($welcomeModal, 'content', $row['content']);
        });
    }

    /**
     * Create the record, or update it when it exists and `--force` is given; null when skipped.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  array{uuid: string}  $row
     * @param  \Closure(TModel): void  $fill
     * @return TModel|null
     */
    private function write(string $type, string $model, array $row, \Closure $fill): ?Model
    {
        $record = $model::findByUuid($row['uuid']);

        if ($record !== null && ! $this->option('force')) {
            $this->counts[$type]['skipped']++;

            return null;
        }

        $this->counts[$type][$record === null ? 'created' : 'updated']++;

        $record ??= new $model(['uuid' => $row['uuid']]);
        $fill($record);
        $record->save();

        return $record;
    }

    /**
     * Write each of the file's locales; locales the file leaves out keep what is stored.
     *
     * @param  array<string, string>  $translations
     */
    private function translate(Model $record, string $attribute, array $translations): void
    {
        foreach ($translations as $locale => $text) {
            $record->setTranslation($attribute, $locale, $text);
        }
    }

    /**
     * @param  list<string>  $uuids
     * @return list<int>
     */
    private function categoryIds(string $faqUuid, array $uuids): array
    {
        $ids = FaqCategory::query()->whereIn('uuid', $uuids)->pluck('id', 'uuid');

        foreach ($uuids as $uuid) {
            if (! $ids->has($uuid)) {
                throw new InvalidArgumentException("FAQ {$faqUuid} names an unknown category: {$uuid}");
            }
        }

        return $ids->values()->all();
    }
}
