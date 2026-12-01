<?php

namespace Tests\Unit;

use App\Enums\Modality;
use App\Http\Controllers\Workspace\MetricsController;
use App\Models\Workspace;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inovector\Mixpost\Facades\WorkspaceManager;
use Tests\TestCase;

/**
 * The metrics page carries what used to sit under the dashboard: the accounts the analytics are
 * fetched for and the workspace's token usage. The suite has no migrated database, so the tables are
 * built in memory.
 */
class MetricsControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.metrics', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'metrics');

        Schema::create('mixpost_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedBigInteger('workspace_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('genie_token_usages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id');
            $table->tinyInteger('modality')->default(Modality::TEXT->value);
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->timestamps();
        });

        WorkspaceManager::setCurrent((new Workspace)->forceFill(['id' => 1]));
    }

    protected function tearDown(): void
    {
        DB::purge('metrics');

        parent::tearDown();
    }

    public function test_the_page_gets_the_accounts_and_the_workspace_token_usage(): void
    {
        DB::table('genie_token_usages')->insert([
            ['workspace_id' => 1, 'input_tokens' => 100, 'output_tokens' => 20, 'created_at' => now()],
            ['workspace_id' => 1, 'input_tokens' => 5, 'output_tokens' => 5, 'created_at' => now()->subYear()],
            ['workspace_id' => 2, 'input_tokens' => 900, 'output_tokens' => 900, 'created_at' => now()],
        ]);

        $request = Request::create('/genie/1/dashboard/metrics', 'GET', [], [], [], ['HTTP_X_INERTIA' => 'true']);
        $this->app->instance('request', $request);

        $payload = (new MetricsController)()->toResponse($request)->getData(true);

        $this->assertSame('Genie/Workspace/Metrics', $payload['component']);
        $this->assertSame([], $payload['props']['accounts']);
        $this->assertSame(['weekly' => 120, 'monthly' => 120, 'total' => 130], $payload['props']['token_usage']);
    }
}
