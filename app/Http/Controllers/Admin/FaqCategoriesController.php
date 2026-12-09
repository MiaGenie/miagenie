<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\StoreFaqCategory;
use App\Http\Requests\Admin\UpdateFaqCategory;
use App\Http\Resources\Admin\FaqCategoryResource;
use App\Models\FaqCategory;
use App\Support\Translatables;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Util;

class FaqCategoriesController extends Controller
{
    public function index(): Response
    {
        $records = FaqCategory::query()
            ->withCount('faqs')
            ->ordered()
            ->paginate(50)
            ->onEachSide(1)
            ->withQueryString();

        return Inertia::render('Genie/Admin/FaqCategories/Index', [
            'records' => fn () => FaqCategoryResource::collection($records),
            'locales' => Util::config('locales'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Genie/Admin/FaqCategories/CreateEdit', [
            'mode' => 'create',
            'record' => null,
            'locales' => Util::config('locales'),
            'activeLocale' => null,
        ]);
    }

    public function store(StoreFaqCategory $storeFaqCategory): RedirectResponse
    {
        $record = $storeFaqCategory->handle();

        return redirect()
            ->route('genie.admin.faq_categories.edit', ['faq_category' => $record->uuid, 'locale' => $storeFaqCategory->input('locale')])
            ->with('success', __('genie.faq_category_created'));
    }

    public function edit(Request $request): Response
    {
        $record = FaqCategory::firstOrFailByUuid($request->route('faq_category'));

        return Inertia::render('Genie/Admin/FaqCategories/CreateEdit', [
            'mode' => 'edit',
            'record' => new FaqCategoryResource($record),
            'locales' => Util::config('locales'),
            'activeLocale' => Translatables::activeLocale($request->query('locale'), $record->contentLocales()),
        ]);
    }

    public function update(UpdateFaqCategory $updateFaqCategory): RedirectResponse
    {
        $updateFaqCategory->handle();

        return redirect()->back()->with('success', __('genie.faq_category_updated'));
    }

    /**
     * The category's FAQs stay; those left without a category are listed under "General".
     */
    public function destroy(Request $request): RedirectResponse
    {
        $record = FaqCategory::findByUuid($request->route('faq_category'));

        if (! $record) {
            return redirect()
                ->route('genie.admin.faq_categories.index')
                ->with('error', __('genie.faq_category_not_found'));
        }

        $record->delete();

        return redirect()
            ->route('genie.admin.faq_categories.index')
            ->with('success', __('genie.faq_category_deleted'));
    }
}
