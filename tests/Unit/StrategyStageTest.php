<?php

namespace Tests\Unit;

use App\Enums\BriefingStatus;
use App\Enums\RunStatus;
use App\Enums\StrategyStatus;
use App\Enums\VersionGroupType;
use App\Genie\Strategy\StrategyStage;
use App\Models\AiRun;
use App\Models\Briefing;
use App\Models\Strategy;
use App\Models\Workspace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inovector\Mixpost\Facades\WorkspaceManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Where a workspace stands on its way to an approved strategy, as the strategy overview and the
 * dashboard read it. The suite has no migrated database, so the tables are built in memory.
 */
class StrategyStageTest extends TestCase
{
    protected StrategyStage $stages;

    /**
     * The answers that satisfy every genie-required briefing field set up below.
     *
     * @var array<string, mixed>
     */
    protected array $answers = ['company' => 'Acme', 'channels' => ['instagram', null]];

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.strategy_stage', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'strategy_stage');

        Schema::create('genie_strategies', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->json('content')->nullable();
            $table->tinyInteger('status');
            $table->timestamps();
        });

        Schema::create('genie_briefings', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->json('content')->nullable();
            $table->unsignedBigInteger('version_id');
            $table->tinyInteger('status');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('genie_ai_runs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->unsignedBigInteger('briefing_id')->nullable();
            $table->unsignedBigInteger('strategy_id')->nullable();
            $table->json('parameters')->nullable();
            $table->uuid('conversation_id')->nullable();
            $table->tinyInteger('status')->default(1);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('genie_workspaces_versions', function (Blueprint $table) {
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('version_id');
            $table->timestamps();
        });

        Schema::create('genie_versions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('genie_version_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('version_id');
            $table->tinyInteger('group_type');
            $table->json('name');
            $table->string('code_name');
            $table->integer('position');
            $table->boolean('genie_required')->default(false);
        });

        DB::table('genie_versions')->insert(['id' => 9, 'name' => 'Current']);
        DB::table('genie_workspaces_versions')->insert(['workspace_id' => 1, 'version_id' => 9]);

        $this->field('company', 'Company', position: 1, required: true);
        $this->field('channels', 'Channels', position: 2, required: true);
        $this->field('notes', 'Notes', position: 3, required: false);

        WorkspaceManager::setCurrent((new Workspace)->forceFill(['id' => 1]));

        $this->stages = new StrategyStage;
    }

    protected function tearDown(): void
    {
        DB::purge('strategy_stage');

        parent::tearDown();
    }

    public function test_a_workspace_without_a_briefing_starts_at_the_briefing(): void
    {
        $this->assertSame('briefing', $this->stages->for(null));
        $this->assertSame(
            ['exists' => false, 'complete' => false, 'missing' => ['Company', 'Channels']],
            $this->stages->briefing()
        );
    }

    public function test_a_draft_briefing_is_not_complete_even_with_every_answer(): void
    {
        $this->briefing($this->answers, BriefingStatus::DRAFT);

        $this->assertSame('briefing', $this->stages->for(null));
        $this->assertSame(
            ['exists' => true, 'complete' => false, 'missing' => []],
            $this->stages->briefing()
        );
    }

    public function test_a_finished_briefing_with_a_blank_required_answer_is_not_complete(): void
    {
        $this->briefing(['company' => 'Acme', 'channels' => [null, '']]);

        $this->assertSame('briefing', $this->stages->for(null));
        $this->assertSame(['Channels'], $this->stages->briefing()['missing']);
    }

    public function test_only_the_newest_briefing_counts(): void
    {
        $this->briefing($this->answers);
        $this->briefing([], BriefingStatus::DRAFT);

        $this->assertFalse($this->stages->briefing()['complete']);
    }

    public function test_a_finished_briefing_without_a_strategy_is_ready_to_generate(): void
    {
        $this->briefing($this->answers);

        $this->assertTrue($this->stages->briefing()['complete']);
        $this->assertSame('generate', $this->stages->for(null));
    }

    public function test_a_strategy_an_admin_asked_to_regenerate_is_ready_to_generate(): void
    {
        $this->briefing($this->answers);
        $waiting = $this->strategy(StrategyStatus::OPEN);

        $this->assertSame('generate', $this->stages->for($waiting));
    }

    /**
     * @return array<string, array{0: StrategyStatus, 1: RunStatus, 2: string}>
     */
    public static function generationStages(): array
    {
        return [
            'queued' => [StrategyStatus::OPEN, RunStatus::OPEN, 'running'],
            'running' => [StrategyStatus::RUNNING, RunStatus::RUNNING, 'running'],
            'resumed after a step review' => [StrategyStatus::REVIEWED, RunStatus::RUNNING, 'running'],
            'run waiting for a step review' => [StrategyStatus::RUNNING, RunStatus::PENDING_REVIEW, 'review'],
            'strategy waiting for a step review' => [StrategyStatus::PENDING_REVIEW, RunStatus::RUNNING, 'review'],
            'run failed' => [StrategyStatus::RUNNING, RunStatus::ERROR, 'error'],
            'strategy failed' => [StrategyStatus::ERROR, RunStatus::COMPLETE, 'error'],
        ];
    }

    #[DataProvider('generationStages')]
    public function test_a_strategy_being_generated_follows_its_own_run(
        StrategyStatus $strategyStatus,
        RunStatus $runStatus,
        string $expected,
    ): void {
        $this->briefing($this->answers);
        $strategy = $this->strategy($strategyStatus, $runStatus);

        $this->assertSame($expected, $this->stages->for($strategy));
    }

    public function test_a_newer_ideas_run_on_the_strategy_does_not_change_its_stage(): void
    {
        $this->briefing($this->answers);
        $strategy = $this->strategy(StrategyStatus::RUNNING, RunStatus::PENDING_REVIEW);

        AiRun::create(['workspace_id' => 1, 'strategy_id' => $strategy->id, 'status' => RunStatus::ERROR]);

        $this->assertSame('review', $this->stages->for($strategy->fresh()));
    }

    public function test_a_finished_strategy_is_past_every_earlier_stage(): void
    {
        $this->briefing([], BriefingStatus::DRAFT);

        $this->assertSame('approval', $this->stages->for($this->strategy(StrategyStatus::PENDING_APPROVAL, RunStatus::COMPLETE)));
        $this->assertSame('approved', $this->stages->for($this->strategy(StrategyStatus::APPROVED, RunStatus::COMPLETE)));
    }

    public function test_only_a_strategy_waiting_for_approval_or_approved_is_presentable(): void
    {
        $presentable = collect(StrategyStatus::cases())
            ->filter(fn (StrategyStatus $status) => $this->stages->isPresentable((new Strategy)->forceFill(['status' => $status])))
            ->values()
            ->all();

        $this->assertSame([StrategyStatus::PENDING_APPROVAL, StrategyStatus::APPROVED], $presentable);
        $this->assertFalse($this->stages->isPresentable(null));
    }

    protected function field(string $codeName, string $name, int $position, bool $required): void
    {
        DB::table('genie_version_fields')->insert([
            'version_id' => 9,
            'group_type' => VersionGroupType::BRIEFINGS->value,
            'name' => json_encode(['en-GB' => $name]),
            'code_name' => $codeName,
            'position' => $position,
            'genie_required' => $required,
        ]);
    }

    /**
     * @param  array<string, mixed>  $content
     */
    protected function briefing(array $content, BriefingStatus $status = BriefingStatus::COMPLETE): Briefing
    {
        return Briefing::create([
            'workspace_id' => 1,
            'content' => $content,
            'version_id' => 9,
            'status' => $status,
        ]);
    }

    protected function strategy(StrategyStatus $status, ?RunStatus $runStatus = null): Strategy
    {
        $strategy = Strategy::create(['workspace_id' => 1, 'status' => $status]);

        if ($runStatus) {
            AiRun::create(['workspace_id' => 1, 'strategy_id' => $strategy->id, 'status' => $runStatus]);
        }

        return $strategy;
    }
}
