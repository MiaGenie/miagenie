<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GeniePage;
use App\Http\Requests\Admin\StoreFaq;
use App\Http\Requests\Admin\UpdateFaq;
use App\Http\Resources\Admin\FaqResource;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Support\Translatables;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\App;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Util;

class FaqsController extends Controller
{
    /**
     * The category filter value for FAQs without a category.
     */
    public const UNCATEGORIZED = 'none';

    /**
     * FAQs filtered by the category tab: all (empty), one category (its uuid) or none.
     */
    public function index(Request $request): Response
    {
        $category = (string) $request->query('category', '');

        $records = Faq::query()
            ->with(['categories', 'pages'])
            ->when($category === self::UNCATEGORIZED, fn (Builder $query) => $query->whereDoesntHave('categories'))
            ->when(
                ! in_array($category, ['', self::UNCATEGORIZED], true),
                fn (Builder $query) => $query->whereHas('categories', fn (Builder $categories) => $categories->where('uuid', $category))
            )
            ->ordered()
            ->paginate(50)
            ->onEachSide(1)
            ->withQueryString();

        return Inertia::render('Genie/Admin/Faqs/Index', [
            'records' => fn () => FaqResource::collection($records),
            'categories' => fn () => $this->categoryOptions(),
            'filter' => ['category' => $category],
            'locales' => Util::config('locales'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Genie/Admin/Faqs/CreateEdit', [
            'mode' => 'create',
            'record' => null,
            'categories' => $this->categoryOptions(),
            'pages' => GeniePage::forSelect(),
            'locales' => Util::config('locales'),
            'activeLocale' => null,
        ]);
    }

    public function store(StoreFaq $storeFaq): RedirectResponse
    {
        $record = $storeFaq->handle();

        return redirect()
            ->route('genie.admin.faqs.edit', ['faq' => $record->uuid, 'locale' => $storeFaq->input('locale')])
            ->with('success', __('genie.faq_created'));
    }

    public function edit(Request $request): Response
    {
        $record = Faq::firstOrFailByUuid($request->route('faq'));
        $record->load(['categories', 'pages']);

        return Inertia::render('Genie/Admin/Faqs/CreateEdit', [
            'mode' => 'edit',
            'record' => new FaqResource($record),
            'categories' => $this->categoryOptions(),
            'pages' => GeniePage::forSelect(),
            'locales' => Util::config('locales'),
            'activeLocale' => Translatables::activeLocale($request->query('locale'), $record->contentLocales()),
        ]);
    }

    public function update(UpdateFaq $updateFaq): RedirectResponse
    {
        $updateFaq->handle();

        return redirect()->back()->with('success', __('genie.faq_updated'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $record = Faq::findByUuid($request->route('faq'));

        if (! $record) {
            return redirect()
                ->route('genie.admin.faqs.index')
                ->with('error', __('genie.faq_not_found'));
        }

        $record->delete();

        return redirect()
            ->route('genie.admin.faqs.index')
            ->with('success', __('genie.faq_deleted'));
    }

    /**
     * @return list<array{id: string, name: string}>
     */
    protected function categoryOptions(): array
    {
        $locale = App::getLocale();

        return FaqCategory::query()
            ->ordered()
            ->get()
            ->map(fn (FaqCategory $category) => ['id' => $category->uuid, 'name' => $category->labelIn($locale, 'name')])
            ->values()
            ->all();
    }
}
