<?php

namespace Tests\Unit;

use App\Enums\GeniePostStatus;
use App\Enums\IdeaStatus;
use App\Enums\StrategyStatus;
use App\Genie\Strategy\StrategyStage;
use App\Http\Controllers\MixpostEnterprise\DashboardController;
use App\Models\Strategy;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Response;
use Inovector\Mixpost\Enums\PostStatus;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Facades\WorkspaceManager;
use Tests\TestCase;

/**
 * The workspace home: the journey stage carried past approval, the counts behind the stat cards,
 * the two post lists and the greeting with its plan badge. The strategy stage itself is covered by
 * StrategyStageTest and stubbed here. The suite has no migrated database, so the tables are built
 * in memory.
 */
class DashboardControllerTest extends TestCase
{
    protected Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.dashboard', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'dashboard');

        Schema::create('genie_strategies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->json('content')->nullable();
            $table->tinyInteger('status');
            $table->timestamps();
        });

        Schema::create('genie_ideas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->string('title')->nullable();
            $table->tinyInteger('status');
            $table->timestamps();
        });

        Schema::create('genie_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('idea_id')->nullable();
            $table->unsignedBigInteger('post_id');
            $table->tinyInteger('status');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('mixpost_posts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->tinyInteger('status')->default(0);
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('mixpost_post_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('account_id')->default(0);
            $table->boolean('is_original')->default(false);
            $table->json('content')->nullable();
            $table->json('options')->nullable();
        });

        Schema::create('mixpost_e_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('paid');
            $table->string('monthly_platform_plan_id')->nullable();
            $table->string('yearly_platform_plan_id')->nullable();
            $table->timestamps();
        });

        Schema::create('mixpost_e_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name');
            $table->string('platform_plan_id')->nullable();
            $table->string('status');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('paused_from')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        $this->workspace = (new Workspace)->forceFill(['id' => 1, 'name' => 'V On Seguros']);
        WorkspaceManager::setCurrent($this->workspace);

        $this->actingAs((new User)->forceFill(['id' => 5, 'name' => 'Álvaro Martins']));

        Settings::put('timezone', 'UTC');
        Settings::put('time_format', 24);
    }

    protected function tearDown(): void
    {
        DB::purge('dashboard');

        parent::tearDown();
    }

    public function test_an_approved_workspace_without_posts_is_generating_ideas(): void
    {
        $this->assertSame('ideas', $this->props('approved')['stage']);
    }

    public function test_an_approved_workspace_with_a_genie_post_is_in_production(): void
    {
        $this->geniePost($this->mixpostPost(PostStatus::DRAFT));

        $this->assertSame('production', $this->props('approved')['stage']);
    }

    public function test_a_genie_post_whose_draft_was_trashed_does_not_put_the_workspace_in_production(): void
    {
        $this->geniePost($this->mixpostPost(PostStatus::DRAFT, trashed: true));

        $this->assertSame('ideas', $this->props('approved')['stage']);
    }

    public function test_the_stages_before_approval_are_passed_through(): void
    {
        $this->geniePost($this->mixpostPost(PostStatus::DRAFT));

        foreach (['briefing', 'generate', 'running', 'review', 'error', 'approval'] as $stage) {
            $this->assertSame($stage, $this->props($stage)['stage']);
        }
    }

    public function test_the_stage_is_read_from_the_newest_strategy(): void
    {
        Strategy::create(['workspace_id' => 1, 'status' => StrategyStatus::APPROVED]);
        $newest = Strategy::create(['workspace_id' => 1, 'status' => StrategyStatus::OPEN]);

        $stages = new class extends StrategyStage
        {
            public ?int $asked = null;

            public function for(?Strategy $strategy): string
            {
                $this->asked = $strategy?->id;

                return 'generate';
            }
        };

        $this->props($stages);

        $this->assertSame($newest->id, $stages->asked);
    }

    public function test_the_stat_cards_count_only_what_waits_on_the_customer(): void
    {
        $this->idea(IdeaStatus::PENDING_REVIEW);
        $this->idea(IdeaStatus::PENDING_REVIEW);
        $this->idea(IdeaStatus::APPROVED);
        $this->idea(IdeaStatus::TRASH);
        $this->idea(IdeaStatus::PENDING_REVIEW, workspaceId: 2);

        $this->mixpostPost(PostStatus::DRAFT);
        $this->mixpostPost(PostStatus::DRAFT);
        $this->mixpostPost(PostStatus::NEEDS_APPROVAL);
        $this->mixpostPost(PostStatus::SCHEDULED);
        $this->mixpostPost(PostStatus::PUBLISHED);
        $this->mixpostPost(PostStatus::FAILED);
        $this->mixpostPost(PostStatus::DRAFT, trashed: true);
        $this->mixpostPost(PostStatus::SCHEDULED, workspaceId: 2);

        $this->assertSame(
            ['ideas_pending' => 2, 'posts_pending' => 3, 'posts_scheduled' => 1],
            $this->props()['stats']
        );
    }

    public function test_urgent_tasks_are_the_newest_posts_waiting_for_approval(): void
    {
        $manual = $this->mixpostPost(PostStatus::NEEDS_APPROVAL, body: '<p>Hello <strong>world</strong></p>', createdAt: '2026-11-20');
        $genie = $this->mixpostPost(PostStatus::DRAFT, body: '<p>Caption</p>', createdAt: '2026-11-25');
        $this->geniePost($genie, $this->idea(IdeaStatus::APPROVED, 'Porque é que os teus seguidores não estão a comprar'));
        $this->mixpostPost(PostStatus::SCHEDULED, createdAt: '2026-11-30');
        $this->mixpostPost(PostStatus::PUBLISHED, createdAt: '2026-11-30');

        $tasks = $this->props()['urgent_tasks'];

        $this->assertSame([
            ['id' => $genie->uuid, 'title' => 'Porque é que os teus seguidores não estão a comprar', 'status' => 'draft', 'date' => null],
            ['id' => $manual->uuid, 'title' => 'Hello world', 'status' => 'needs_approval', 'date' => null],
        ], $tasks);
    }

    public function test_a_genie_post_whose_idea_has_no_title_is_listed_by_its_caption(): void
    {
        $post = $this->mixpostPost(PostStatus::DRAFT, body: '<p>Caption</p>');
        $this->geniePost($post, $this->idea(IdeaStatus::APPROVED, null));

        $this->assertSame('Caption', $this->props()['urgent_tasks'][0]['title']);
    }

    public function test_the_lists_show_at_most_five_posts(): void
    {
        foreach (range(1, 7) as $day) {
            $this->mixpostPost(PostStatus::DRAFT, createdAt: "2026-11-0{$day}");
            $this->mixpostPost(PostStatus::PUBLISHED, publishedAt: "2026-11-0{$day} 10:00:00");
        }

        $props = $this->props();

        $this->assertCount(5, $props['urgent_tasks']);
        $this->assertCount(5, $props['recent_posts']);
    }

    public function test_recent_content_is_the_newest_published_posts_with_their_date(): void
    {
        $older = $this->mixpostPost(PostStatus::PUBLISHED, body: '<p>Older</p>', publishedAt: '2026-11-02 09:30:00');
        $newer = $this->mixpostPost(PostStatus::PUBLISHED, body: '<p>Newer</p>', publishedAt: '2026-11-28 18:05:00');
        $this->mixpostPost(PostStatus::SCHEDULED, body: '<p>Scheduled</p>');
        $this->mixpostPost(PostStatus::DRAFT, body: '<p>Draft</p>');

        $recent = $this->props()['recent_posts'];

        $this->assertSame([$newer->uuid, $older->uuid], array_column($recent, 'id'));
        $this->assertSame(['Newer', 'Older'], array_column($recent, 'title'));
        $this->assertSame('Sat, Nov 28, 18:05', $recent[0]['date']);
    }

    public function test_the_lists_are_empty_without_posts(): void
    {
        $props = $this->props();

        $this->assertSame([], $props['urgent_tasks']);
        $this->assertSame([], $props['recent_posts']);
    }

    public function test_the_greeting_uses_the_first_name_and_the_workspace(): void
    {
        $greeting = $this->props()['greeting'];

        $this->assertSame('Álvaro', $greeting['name']);
        $this->assertSame('V On Seguros', $greeting['workspace']);
    }

    public function test_a_workspace_on_a_generic_trial_shows_the_trial_badge(): void
    {
        $this->workspace->forceFill(['generic_trial_ends_at' => now()->addDays(3)]);

        $this->assertSame(__('genie.home.trial'), $this->props()['greeting']['plan']);
    }

    public function test_a_subscribed_workspace_shows_its_plan(): void
    {
        $this->plan('StrategyGenie', 'pri_strategy');
        $this->subscription('pri_strategy');

        $this->assertSame('StrategyGenie', $this->props()['greeting']['plan']);
    }

    public function test_a_subscription_on_trial_shows_the_trial_badge(): void
    {
        $this->plan('StrategyGenie', 'pri_strategy');
        $this->subscription('pri_strategy', trialEndsAt: now()->addDays(5));

        $this->assertSame(__('genie.home.trial'), $this->props()['greeting']['plan']);
    }

    public function test_an_ended_subscription_falls_back_to_the_plan_an_admin_granted(): void
    {
        $this->plan('StrategyGenie', 'pri_strategy');
        $granted = $this->plan('AIGenie');
        $this->subscription('pri_strategy', endsAt: now()->subDay());
        $this->workspace->forceFill(['generic_subscription_plan_id' => $granted]);

        $this->assertSame('AIGenie', $this->props()['greeting']['plan']);
    }

    public function test_a_workspace_without_a_plan_shows_no_badge(): void
    {
        $this->assertNull($this->props()['greeting']['plan']);
    }

    /**
     * The page props, with the strategy stage stubbed to the one given.
     *
     * @return array<string, mixed>
     */
    protected function props(string|StrategyStage $stage = 'approved'): array
    {
        $stages = $stage instanceof StrategyStage ? $stage : new class($stage) extends StrategyStage
        {
            public function __construct(private string $stage) {}

            public function for(?Strategy $strategy): string
            {
                return $this->stage;
            }
        };

        $request = Request::create('/genie/1/dashboard', 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);
        $this->app->instance('request', $request);

        /** @var Response $page */
        $page = (new DashboardController)($stages);
        $payload = $page->toResponse($request)->getData(true);

        $this->assertSame('Genie/Workspace/Dashboard', $payload['component']);

        return $payload['props'];
    }

    protected function mixpostPost(
        PostStatus $status,
        string $body = '<p>Body</p>',
        string $createdAt = '2026-11-01',
        ?string $publishedAt = null,
        bool $trashed = false,
        int $workspaceId = 1,
    ): object {
        $uuid = (string) Str::uuid();

        $id = DB::table('mixpost_posts')->insertGetId([
            'uuid' => $uuid,
            'workspace_id' => $workspaceId,
            'status' => $status->value,
            'published_at' => $publishedAt,
            'deleted_at' => $trashed ? Carbon::parse($createdAt) : null,
            'created_at' => Carbon::parse($createdAt),
            'updated_at' => Carbon::parse($createdAt),
        ]);

        DB::table('mixpost_post_versions')->insert([
            'post_id' => $id,
            'account_id' => 0,
            'is_original' => true,
            'content' => json_encode([['body' => $body, 'media' => [], 'url' => '']]),
        ]);

        return (object) ['id' => $id, 'uuid' => $uuid];
    }

    protected function geniePost(object $post, ?int $ideaId = null): void
    {
        DB::table('genie_posts')->insert([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => 1,
            'idea_id' => $ideaId,
            'post_id' => $post->id,
            'status' => GeniePostStatus::READY->value,
        ]);
    }

    protected function idea(IdeaStatus $status, ?string $title = 'Idea', int $workspaceId = 1): int
    {
        return DB::table('genie_ideas')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => $workspaceId,
            'title' => $title,
            'status' => $status->value,
        ]);
    }

    protected function plan(string $name, ?string $platformPlanId = null): int
    {
        return DB::table('mixpost_e_plans')->insertGetId([
            'name' => $name,
            'monthly_platform_plan_id' => $platformPlanId,
        ]);
    }

    protected function subscription(string $platformPlanId, ?Carbon $trialEndsAt = null, ?Carbon $endsAt = null): void
    {
        DB::table('mixpost_e_subscriptions')->insert([
            'workspace_id' => 1,
            'name' => 'default',
            'platform_plan_id' => $platformPlanId,
            'status' => $trialEndsAt ? 'trialing' : 'active',
            'trial_ends_at' => $trialEndsAt,
            'ends_at' => $endsAt,
            'created_at' => now(),
        ]);
    }
}
