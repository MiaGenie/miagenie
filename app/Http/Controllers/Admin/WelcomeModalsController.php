<?php

namespace App\Http\Controllers\Admin;

use App\Enums\GeniePage;
use App\Http\Requests\Admin\StoreWelcomeModal;
use App\Http\Requests\Admin\UpdateWelcomeModal;
use App\Http\Resources\Admin\WelcomeModalResource;
use App\Models\WelcomeModal;
use App\Support\Translatables;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Util;

class WelcomeModalsController extends Controller
{
    public function index(): Response
    {
        $records = WelcomeModal::query()
            ->withCount('viewers')
            ->orderBy('id')
            ->paginate(50)
            ->onEachSide(1)
            ->withQueryString();

        return Inertia::render('Genie/Admin/WelcomeModals/Index', [
            'records' => fn () => WelcomeModalResource::collection($records),
            'locales' => Util::config('locales'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Genie/Admin/WelcomeModals/CreateEdit', [
            'mode' => 'create',
            'record' => null,
            'pages' => $this->pageOptions(),
            'locales' => Util::config('locales'),
            'activeLocale' => null,
        ]);
    }

    public function store(StoreWelcomeModal $storeWelcomeModal): RedirectResponse
    {
        $record = $storeWelcomeModal->handle();

        return redirect()
            ->route('genie.admin.welcome_modals.edit', ['welcome_modal' => $record->uuid, 'locale' => $storeWelcomeModal->input('locale')])
            ->with('success', __('genie.welcome_modal_created'));
    }

    public function edit(Request $request): Response
    {
        $record = WelcomeModal::firstOrFailByUuid($request->route('welcome_modal'));

        return Inertia::render('Genie/Admin/WelcomeModals/CreateEdit', [
            'mode' => 'edit',
            'record' => new WelcomeModalResource($record),
            'pages' => $this->pageOptions($record),
            'locales' => Util::config('locales'),
            'activeLocale' => Translatables::activeLocale($request->query('locale'), $record->contentLocales()),
        ]);
    }

    public function update(UpdateWelcomeModal $updateWelcomeModal): RedirectResponse
    {
        $updateWelcomeModal->handle();

        return redirect()->back()->with('success', __('genie.welcome_modal_updated'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $record = WelcomeModal::findByUuid($request->route('welcome_modal'));

        if (! $record) {
            return redirect()
                ->route('genie.admin.welcome_modals.index')
                ->with('error', __('genie.welcome_modal_not_found'));
        }

        $record->delete();

        return redirect()
            ->route('genie.admin.welcome_modals.index')
            ->with('success', __('genie.welcome_modal_deleted'));
    }

    /**
     * Every page, flagged when another welcome modal already has it (a page has at most one).
     *
     * @return list<array{value: string, title: string, taken: bool}>
     */
    protected function pageOptions(?WelcomeModal $current = null): array
    {
        $taken = WelcomeModal::query()
            ->when($current, fn ($query) => $query->whereKeyNot($current->id))
            ->pluck('page')
            ->map(fn (GeniePage $page) => $page->value)
            ->all();

        return array_map(
            fn (array $page) => $page + ['taken' => in_array($page['value'], $taken, true)],
            GeniePage::forSelect()
        );
    }
}
