<?php

namespace App\Http\Controllers\Workspace;

use App\Models\TokenUsage;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Facades\WorkspaceManager;
use Inovector\Mixpost\Http\Base\Resources\AccountResource;
use Inovector\Mixpost\Models\Account;

/**
 * How the workspace is doing: the social accounts' analytics, fetched by the page from Mixpost's
 * reports endpoint, and the AI tokens the workspace has used.
 */
class MetricsController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Genie/Workspace/Metrics', [
            'accounts' => AccountResource::collection(Account::oldest()->get())->resolve(),
            'token_usage' => TokenUsage::totalsFor(WorkspaceManager::current()),
        ]);
    }
}
