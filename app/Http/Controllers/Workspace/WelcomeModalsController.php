<?php

namespace App\Http\Controllers\Workspace;

use App\Models\WelcomeModal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Remembers which welcome modals the user has seen, so each opens only once.
 */
class WelcomeModalsController extends Controller
{
    /**
     * Mark the closed modal as seen; with `all`, every existing modal, so none opens again
     * (modals added later still do).
     */
    public function dismiss(Request $request): JsonResponse
    {
        $request->validate([
            'all' => ['sometimes', 'boolean'],
        ]);

        $welcomeModal = WelcomeModal::firstOrFailByUuid($request->route('welcomeModal'));
        $userId = (int) $request->user()->getAuthIdentifier();

        if ($request->boolean('all')) {
            WelcomeModal::query()
                ->unseenBy($userId)
                ->each(fn (WelcomeModal $unseen) => $unseen->markViewedBy($userId));
        } else {
            $welcomeModal->markViewedBy($userId);
        }

        return response()->json(['dismissed' => true]);
    }
}
