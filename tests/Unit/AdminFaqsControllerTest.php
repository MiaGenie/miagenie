<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Http\Controllers\Admin\FaqsController;
use Illuminate\Support\Facades\App;

/**
 * The admin FAQ grid: tabs for all FAQs, each category, and those without one.
 */
class AdminFaqsControllerTest extends HelpTestCase
{
    /**
     * @return array<string, mixed>
     */
    protected function index(string $category = ''): array
    {
        $request = $this->request('/genie/admin/faqs', $category === '' ? [] : ['category' => $category]);

        return $this->props((new FaqsController)->index($request), 'Genie/Admin/Faqs/Index');
    }

    public function test_the_grid_filters_by_category_tab(): void
    {
        App::setLocale('en-GB');

        $start = $this->category(['en-GB' => 'Getting started'], position: 1);
        $billing = $this->category(['en-GB' => 'Billing'], position: 2);

        $first = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>A</p>'], categories: [$start], position: 1);
        $both = $this->faq(['en-GB' => 'What does it cost?'], ['en-GB' => '<p>B</p>'], categories: [$start, $billing], position: 2);
        $loose = $this->faq(['en-GB' => 'Who are you?'], ['en-GB' => '<p>C</p>'], position: 3);

        $this->assertSame([$first->uuid, $both->uuid, $loose->uuid], array_column($this->index()['records']['data'], 'id'));
        $this->assertSame([$first->uuid, $both->uuid], array_column($this->index($start->uuid)['records']['data'], 'id'));
        $this->assertSame([$both->uuid], array_column($this->index($billing->uuid)['records']['data'], 'id'));
        $this->assertSame([$loose->uuid], array_column($this->index(FaqsController::UNCATEGORIZED)['records']['data'], 'id'));

        $props = $this->index($billing->uuid);
        $this->assertSame(['category' => $billing->uuid], $props['filter']);
        $this->assertSame(['Getting started', 'Billing'], array_column($props['categories'], 'name'));
    }

    public function test_a_row_labels_the_faq_in_the_admin_locale_or_the_one_it_is_written_in(): void
    {
        App::setLocale('de-DE');

        $category = $this->category(['pt-PT' => 'Primeiros passos']);
        $this->faq(['pt-PT' => 'Como começo?'], ['pt-PT' => '<p>A</p>'], [GeniePage::IDEAS], [$category]);

        $row = $this->index()['records']['data'][0];

        $this->assertSame('Como começo?', $row['label']);
        $this->assertSame(['pt-PT'], $row['content_locales']);
        $this->assertSame('Primeiros passos', $row['categories'][0]['name']);
        $this->assertSame([GeniePage::IDEAS->value], array_column($row['pages'], 'value'));
    }
}
