<?php

namespace App\Http\Controllers\MixpostEnterprise;

use App\Enums\IdeaStatus;
use App\Genie\Strategy\StrategyStage;
use App\Models\GeniePost;
use App\Models\Idea;
use App\Models\Strategy;
use App\Models\Workspace;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Facades\WorkspaceManager;
use Inovector\Mixpost\Models\Post;
use Inovector\Mixpost\Util;

/**
 * The workspace home: where the workspace stands on its way from briefing to posts, what is
 * waiting on the customer, and the way into each area. Analytics have their own page
 * (Workspace\MetricsController).
 */
class DashboardController extends Controller
{
    /**
     * How many posts each list on the page shows.
     */
    private const LIST_SIZE = 5;

    /**
     * Posts waiting on the customer. Genie leaves every post it produces as a draft, so drafts are
     * waiting for approval as much as the posts Mixpost marks NEEDS_APPROVAL.
     */
    private const PENDING_STATUSES = [PostStatus::DRAFT, PostStatus::NEEDS_APPROVAL];

    public function __invoke(StrategyStage $stages): Response
    {
        $urgentPosts = Post::with('versions')
            ->whereIn('status', self::PENDING_STATUSES)
            ->latest()
            ->limit(self::LIST_SIZE)
            ->get();

        $recentPosts = Post::with('versions')
            ->where('status', PostStatus::PUBLISHED)
            ->latest('published_at')
            ->limit(self::LIST_SIZE)
            ->get();

        $ideaTitles = $this->ideaTitles($urgentPosts->concat($recentPosts));

        return Inertia::render('Genie/Workspace/Dashboard', [
            'greeting' => $this->greeting(),
            'stage' => $this->stage($stages),
            'stats' => [
                'ideas_pending' => Idea::where('status', IdeaStatus::PENDING_REVIEW)->count(),
                'posts_pending' => Post::whereIn('status', self::PENDING_STATUSES)->count(),
                'posts_scheduled' => Post::where('status', PostStatus::SCHEDULED)->count(),
            ],
            'urgent_tasks' => $urgentPosts->map(fn (Post $post) => $this->listItem($post, $ideaTitles))->values(),
            'recent_posts' => $recentPosts->map(fn (Post $post) => $this->listItem($post, $ideaTitles, $post->published_at))->values(),
        ]);
    }

    /**
     * The strategy stage, carried on past approval: an approved workspace is generating ideas until
     * Genie produces its first post, and in production from then on. The newest strategy decides
     * until it is approved, so a regeneration an admin asked for brings the customer back to it.
     *
     * @return 'briefing'|'generate'|'running'|'review'|'error'|'approval'|'ideas'|'production'
     */
    private function stage(StrategyStage $stages): string
    {
        $stage = $stages->for(Strategy::latest('id')->first());

        if ($stage !== 'approved') {
            return $stage;
        }

        return GeniePost::whereHas('mixpostPost')->exists() ? 'production' : 'ideas';
    }

    /**
     * @return array{name: string, workspace: string, plan: string|null}
     */
    private function greeting(): array
    {
        /** @var Workspace $workspace */
        $workspace = WorkspaceManager::current();

        return [
            'name' => Str::before(trim((string) Auth::user()->name), ' '),
            'workspace' => $workspace->name,
            'plan' => $this->planLabel($workspace),
        ];
    }

    /**
     * The plan the workspace is on, as the badge beside its name shows it: a trial reads as such,
     * then the plan of a subscription still in force, then the plan an admin granted. Workspaces
     * with unlimited access and no plan show no badge.
     */
    private function planLabel(Workspace $workspace): ?string
    {
        if ($workspace->onGenericTrial()) {
            return __('genie.home.trial');
        }

        $subscription = $workspace->subscription();

        if ($subscription?->valid()) {
            return $subscription->onTrial() ? __('genie.home.trial') : $subscription->plan()?->name;
        }

        return $workspace->genericSubscriptionPlan?->name;
    }

    /**
     * The title of the idea each Genie post was produced from, keyed by Mixpost post id.
     *
     * @param  Collection<int, Post>  $posts
     * @return array<int, string>
     */
    private function ideaTitles(Collection $posts): array
    {
        if ($posts->isEmpty()) {
            return [];
        }

        return GeniePost::whereIn('post_id', $posts->pluck('id')->unique())
            ->with('idea:id,title')
            ->get()
            ->filter(fn (GeniePost $geniePost) => filled($geniePost->idea?->title))
            ->mapWithKeys(fn (GeniePost $geniePost) => [$geniePost->post_id => $geniePost->idea->title])
            ->all();
    }

    /**
     * A post as the dashboard lists it: by the idea it was produced from, or by the start of its
     * caption when it is not a Genie post.
     *
     * @param  array<int, string>  $ideaTitles
     * @return array{id: string, title: string, status: string, date: string|null}
     */
    private function listItem(Post $post, array $ideaTitles, ?CarbonInterface $date = null): array
    {
        return [
            'id' => $post->uuid,
            'title' => $ideaTitles[$post->id] ?? $this->excerpt($post),
            'status' => strtolower($post->status->name),
            'date' => $date?->tz(Settings::get('timezone'))->translatedFormat('D, M j, '.Util::timeFormat()),
        ];
    }

    private function excerpt(Post $post): string
    {
        $version = $post->versions->firstWhere('is_original', true) ?? $post->versions->first();

        return Str::limit(Util::removeHtmlTags((string) ($version?->content[0]['body'] ?? '')), 120);
    }
}
