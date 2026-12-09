<?php

namespace Tests\Unit;

use App\Http\Controllers\Workspace\FaqsController;
use Illuminate\Support\Facades\App;

/**
 * The FAQs page groups the FAQs written in the user's locale by category, then "General".
 */
class WorkspaceFaqsControllerTest extends HelpTestCase
{
    /**
     * @return list<array<string, mixed>>
     */
    protected function faqGroups(): array
    {
        $this->request('/genie/1/faqs');

        return $this->props((new FaqsController)(), 'Genie/Workspace/Faqs/Index')['groups'];
    }

    public function test_faqs_are_grouped_by_category_then_general(): void
    {
        App::setLocale('en-GB');

        $billing = $this->category(['en-GB' => 'Billing'], ['en-GB' => 'Plans and invoices'], position: 2);
        $start = $this->category(['en-GB' => 'Getting started'], position: 1);
        $this->category(['en-GB' => 'Empty'], position: 3);

        $first = $this->faq(['en-GB' => 'How do I start?'], ['en-GB' => '<p>A</p>'], categories: [$start]);
        $both = $this->faq(['en-GB' => 'Is there a trial?'], ['en-GB' => '<p>B</p>'], categories: [$start, $billing]);
        $loose = $this->faq(['en-GB' => 'Who are you?'], ['en-GB' => '<p>C</p>']);

        $groups = $this->faqGroups();

        $this->assertSame([$start->uuid, $billing->uuid, FaqsController::GENERAL], array_column($groups, 'id'));
        $this->assertSame([$first->uuid, $both->uuid], array_column($groups[0]['faqs'], 'id'));
        $this->assertSame([$both->uuid], array_column($groups[1]['faqs'], 'id'));
        $this->assertSame('Plans and invoices', $groups[1]['description']);
        $this->assertSame([$loose->uuid], array_column($groups[2]['faqs'], 'id'));
        $this->assertSame('General', $groups[2]['name']);
    }

    public function test_untranslated_faqs_are_hidden_but_category_names_fall_back(): void
    {
        App::setLocale('pt-PT');

        $start = $this->category(['en-GB' => 'Getting started']);
        $this->faq(['pt-PT' => 'Como começo?'], ['pt-PT' => '<p>A</p>'], categories: [$start]);
        $this->faq(['en-GB' => 'Who are you?'], ['en-GB' => '<p>C</p>']);

        $groups = $this->faqGroups();

        $this->assertSame(['Getting started'], array_column($groups, 'name'));
        $this->assertSame(['Como começo?'], array_column($groups[0]['faqs'], 'question'));
    }

    public function test_a_locale_without_faqs_has_no_groups(): void
    {
        App::setLocale('it-IT');

        $this->faq(['en-GB' => 'Who are you?'], ['en-GB' => '<p>C</p>']);

        $this->assertSame([], $this->faqGroups());
    }
}
