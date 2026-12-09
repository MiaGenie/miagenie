<?php

namespace Tests\Unit;

use App\Enums\FunnelStage;
use App\Enums\IdeaSource;
use App\Enums\IdeaStatus;
use App\Enums\PostFormat;
use App\Http\Requests\Workspace\Idea\UpdateIdea;
use App\Models\Idea;
use App\Models\Workspace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Facades\WorkspaceManager;
use Tests\TestCase;

/**
 * The idea edit form: the post format, funnel stage and content pillar are fixed once the idea
 * exists, so the submitted ones are ignored and the stored format decides the publish targets.
 * The suite has no migrated database, so the tables are built in memory.
 */
class UpdateIdeaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.update_idea', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'update_idea');

        Schema::create('genie_ideas', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->string('title');
            $table->text('goal')->nullable();
            $table->text('suggested_content')->nullable();
            $table->text('multimedia_suggestion')->nullable();
            $table->text('production_instructions')->nullable();
            $table->json('images')->nullable();
            $table->json('publish_to')->nullable();
            $table->tinyInteger('status');
            $table->tinyInteger('source');
            $table->tinyInteger('funnel_stage')->nullable();
            $table->tinyInteger('post_format')->nullable();
            $table->string('content_pillar')->nullable();
            $table->timestamps();
        });

        Schema::create('mixpost_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name');
            $table->string('provider');
            $table->timestamps();
        });

        WorkspaceManager::setCurrent((new Workspace)->forceFill(['id' => 1, 'name' => 'V On Seguros']));
    }

    protected function tearDown(): void
    {
        DB::purge('update_idea');

        parent::tearDown();
    }

    public function test_the_format_funnel_stage_and_content_pillar_are_kept(): void
    {
        $idea = $this->idea(PostFormat::CAROUSEL, FunnelStage::AWARENESS, 'Education');

        $this->update($idea, [
            'title' => 'Five ways to save on car insurance',
            'post_format' => PostFormat::LONG_VIDEO->value,
            'funnel_stage' => FunnelStage::CONVERSION->value,
            'content_pillar' => 'Promotion',
        ]);

        $idea->refresh();

        $this->assertSame('Five ways to save on car insurance', $idea->title);
        $this->assertSame(PostFormat::CAROUSEL, $idea->post_format);
        $this->assertSame(FunnelStage::AWARENESS, $idea->funnel_stage);
        $this->assertSame('Education', $idea->content_pillar);
    }

    public function test_a_blank_format_funnel_stage_and_content_pillar_do_not_clear_the_stored_ones(): void
    {
        $idea = $this->idea(PostFormat::CAROUSEL, FunnelStage::AWARENESS, 'Education');

        $this->update($idea, ['post_format' => null, 'funnel_stage' => null, 'content_pillar' => null]);

        $idea->refresh();

        $this->assertSame(PostFormat::CAROUSEL, $idea->post_format);
        $this->assertSame(FunnelStage::AWARENESS, $idea->funnel_stage);
        $this->assertSame('Education', $idea->content_pillar);
    }

    public function test_invalid_format_funnel_stage_and_content_pillar_are_ignored_rather_than_refused(): void
    {
        $idea = $this->idea(PostFormat::CAROUSEL, FunnelStage::AWARENESS, 'Education');

        $this->update($idea, ['post_format' => 99, 'funnel_stage' => 'unknown', 'content_pillar' => str_repeat('x', 300)]);

        $idea->refresh();

        $this->assertSame(PostFormat::CAROUSEL, $idea->post_format);
        $this->assertSame(FunnelStage::AWARENESS, $idea->funnel_stage);
        $this->assertSame('Education', $idea->content_pillar);
    }

    public function test_publish_targets_follow_the_stored_format_not_the_submitted_one(): void
    {
        $this->account('instagram');
        $this->account('youtube');
        $idea = $this->idea(PostFormat::CAROUSEL);

        $errors = $this->errors(fn () => $this->update($idea, [
            'post_format' => PostFormat::LONG_VIDEO->value,
            'publish_to' => ['youtube'],
        ]));

        $this->assertArrayHasKey('publish_to.0', $errors);

        $this->update($idea, [
            'post_format' => PostFormat::LONG_VIDEO->value,
            'publish_to' => ['instagram'],
        ]);

        $this->assertSame(['instagram'], $idea->refresh()->publish_to);
    }

    public function test_an_idea_without_a_format_can_be_published_to_every_configured_provider(): void
    {
        $this->account('instagram');
        $this->account('youtube');
        $idea = $this->idea(null);

        $this->update($idea, [
            'post_format' => PostFormat::CAROUSEL->value,
            'publish_to' => ['youtube', 'instagram'],
        ]);

        $idea->refresh();

        $this->assertNull($idea->post_format);
        $this->assertSame(['youtube', 'instagram'], $idea->publish_to);
    }

    protected function idea(?PostFormat $format, ?FunnelStage $funnelStage = null, ?string $contentPillar = null): Idea
    {
        $id = DB::table('genie_ideas')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => 1,
            'title' => 'Idea',
            'status' => IdeaStatus::PENDING_REVIEW->value,
            'source' => IdeaSource::GENIE->value,
            'post_format' => $format?->value,
            'funnel_stage' => $funnelStage?->value,
            'content_pillar' => $contentPillar,
        ]);

        return Idea::query()->findOrFail($id);
    }

    protected function account(string $provider): void
    {
        DB::table('mixpost_accounts')->insert([
            'uuid' => (string) Str::uuid(),
            'workspace_id' => 1,
            'name' => ucfirst($provider),
            'provider' => $provider,
        ]);
    }

    /**
     * The edit form as the page sends it, with the given fields changed, validated as the router
     * would before handing it to the controller.
     *
     * @param  array<string, mixed>  $changes
     */
    protected function update(Idea $idea, array $changes): void
    {
        $input = array_merge([
            'title' => $idea->title,
            'status' => $idea->status->value,
            'source' => $idea->source->value,
            'post_format' => $idea->post_format?->value,
            'funnel_stage' => $idea->funnel_stage?->value,
            'content_pillar' => $idea->content_pillar,
            'publish_to' => [],
        ], $changes);

        $request = UpdateIdea::create('genie/ideas/'.$idea->uuid, 'PUT', $input);

        $route = (new Route('PUT', 'genie/ideas/{idea}', []))->bind($request);
        $route->setParameter('idea', $idea->uuid);

        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);
        $request->validateResolved();
        $request->handle();
    }

    /**
     * @return array<string, list<string>>
     */
    protected function errors(callable $submit): array
    {
        try {
            $submit();
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        $this->fail('The form was accepted.');
    }
}
