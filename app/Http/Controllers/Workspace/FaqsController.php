<?php

namespace App\Http\Controllers\Workspace;

use App\Models\Faq;
use App\Models\FaqCategory;
use App\Support\PageHelp;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The FAQs page: the FAQs written in the user's locale, grouped by category (a FAQ in several
 * categories is in each), then the uncategorized ones under "General". Empty groups are left out.
 */
class FaqsController extends Controller
{
    /**
     * The id of the group of FAQs without a category.
     */
    public const GENERAL = 'general';

    public function __invoke(): Response
    {
        $locale = App::getLocale();

        $faqs = Faq::query()
            ->with('categories')
            ->withContentIn($locale)
            ->ordered()
            ->get()
            ->filter(fn (Faq $faq) => $faq->hasContentIn($locale))
            ->values();

        return Inertia::render('Genie/Workspace/Faqs/Index', [
            'groups' => $this->groups($faqs, $locale),
        ]);
    }

    /**
     * @param  Collection<int, Faq>  $faqs
     * @return list<array{id: string, name: string, description: string, faqs: list<array{id: string, question: string, answer: string}>}>
     */
    protected function groups(Collection $faqs, string $locale): array
    {
        $groups = FaqCategory::query()
            ->ordered()
            ->get()
            ->map(fn (FaqCategory $category) => [
                'id' => $category->uuid,
                'name' => $category->labelIn($locale, 'name'),
                'description' => $category->labelIn($locale, 'description'),
                'faqs' => $faqs
                    ->filter(fn (Faq $faq) => $faq->categories->contains($category))
                    ->map(fn (Faq $faq) => PageHelp::faq($faq, $locale))
                    ->values()
                    ->all(),
            ]);

        $groups->push([
            'id' => self::GENERAL,
            'name' => __('genie.faq_general'),
            'description' => '',
            'faqs' => $faqs
                ->filter(fn (Faq $faq) => $faq->categories->isEmpty())
                ->map(fn (Faq $faq) => PageHelp::faq($faq, $locale))
                ->values()
                ->all(),
        ]);

        return $groups
            ->filter(fn (array $group) => $group['faqs'] !== [])
            ->values()
            ->all();
    }
}
