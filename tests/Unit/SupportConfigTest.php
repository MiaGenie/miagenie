<?php

namespace Tests\Unit;

use App\Configs\SupportConfig;
use App\Http\Controllers\Admin\ConfigsController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SupportConfigTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.support_config', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'support_config');

        Schema::create('genie_configs', function (Blueprint $table) {
            $table->id();
            $table->string('group');
            $table->string('name');
            $table->json('payload')->nullable();
        });
    }

    protected function tearDown(): void
    {
        DB::purge('support_config');

        parent::tearDown();
    }

    protected function submit(?string $email): void
    {
        (new ConfigsController)->update(Request::create('/', 'PUT', ['support' => ['email' => $email]]));
    }

    public function test_the_default_address_is_used_until_one_is_saved(): void
    {
        $this->assertSame(SupportConfig::DEFAULT_EMAIL, app(SupportConfig::class)->email());
    }

    public function test_the_saved_address_replaces_the_default(): void
    {
        $this->submit('help@example.com');

        $this->assertSame('help@example.com', app(SupportConfig::class)->email());
    }

    public function test_a_cleared_address_falls_back_to_the_default(): void
    {
        $this->submit('help@example.com');
        $this->submit(null);

        $this->assertSame(SupportConfig::DEFAULT_EMAIL, app(SupportConfig::class)->email());
    }

    public function test_a_cleared_address_is_served_from_the_cache(): void
    {
        $this->submit('help@example.com');
        $this->submit(null);

        DB::enableQueryLog();

        app(SupportConfig::class)->email();
        app(SupportConfig::class)->email();

        $this->assertSame([], DB::getQueryLog());
    }

    public function test_an_invalid_address_is_refused_and_nothing_is_saved(): void
    {
        try {
            $this->submit('not-an-address');
            $this->fail('An invalid address was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('support.email', $exception->errors());
        }

        $this->assertDatabaseCount('genie_configs', 0);
    }
}
