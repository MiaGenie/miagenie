<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\User;
use App\Models\WelcomeModal;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Response;
use Tests\TestCase;

/**
 * FAQs, FAQ categories and welcome modals on an in-memory database built by their own
 * migrations (0059–0061), since the suite has no migrated database.
 */
abstract class HelpTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.help', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        config()->set('database.default', 'help');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        foreach (['0059_create_genie_faq_categories_table', '0060_create_genie_faqs_table', '0061_create_genie_welcome_modals_table'] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
    }

    protected function tearDown(): void
    {
        DB::purge('help');

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $question
     * @param  array<string, string>  $answer
     * @param  list<GeniePage>  $pages
     * @param  list<FaqCategory>  $categories
     */
    protected function faq(array $question, array $answer, array $pages = [], array $categories = [], int $position = 0): Faq
    {
        $faq = new Faq(['position' => $position]);
        $faq->setTranslations('question', $question);
        $faq->setTranslations('answer', $answer);
        $faq->save();

        $faq->syncPages(array_map(fn (GeniePage $page) => $page->value, $pages));
        $faq->categories()->sync(array_map(fn (FaqCategory $category) => $category->id, $categories));

        return $faq->refresh();
    }

    /**
     * @param  array<string, string>  $name
     * @param  array<string, string>  $description
     */
    protected function category(array $name, array $description = [], int $position = 0): FaqCategory
    {
        $category = new FaqCategory(['position' => $position]);
        $category->setTranslations('name', $name);
        $category->setTranslations('description', $description);
        $category->save();

        return $category->refresh();
    }

    /**
     * @param  array<string, string>  $title
     * @param  array<string, string>  $content
     */
    protected function welcomeModal(GeniePage $page, array $title, array $content): WelcomeModal
    {
        $welcomeModal = new WelcomeModal(['page' => $page]);
        $welcomeModal->setTranslations('title', $title);
        $welcomeModal->setTranslations('content', $content);
        $welcomeModal->save();

        return $welcomeModal->refresh();
    }

    protected function user(int $id = 5): User
    {
        $user = (new User)->forceFill(['id' => $id, 'name' => 'Álvaro Martins', 'email' => "user{$id}@example.com"]);
        $user->save();

        return $user;
    }

    /**
     * A form request posted to a route with the given parameters, validated as the router
     * would before handing it to the controller.
     *
     * @param  class-string<FormRequest>  $form
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $parameters
     */
    protected function formRequest(string $form, string $method, array $input, array $parameters = []): FormRequest
    {
        $request = $form::create('genie/admin/test', $method, $input);

        $route = (new Route($method, 'genie/admin/test', []))->bind($request);

        foreach ($parameters as $name => $value) {
            $route->setParameter($name, $value);
        }

        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);
        $request->validateResolved();

        return $request;
    }

    /**
     * A plain Inertia GET request, optionally for a named route with parameters.
     *
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $parameters
     */
    protected function request(string $uri, array $query = [], ?string $routeName = null, array $parameters = [], string $method = 'GET'): Request
    {
        $request = Request::create($uri, $method, $query, [], [], ['HTTP_X_INERTIA' => 'true']);

        $route = (new Route($method, ltrim($uri, '/'), []))->bind($request);

        if ($routeName !== null) {
            $route->name($routeName);
        }

        foreach ($parameters as $name => $value) {
            $route->setParameter($name, $value);
        }

        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        return $request;
    }

    /**
     * The page props an Inertia response would send to the browser, after checking which page
     * it renders.
     *
     * @return array<string, mixed>
     */
    protected function props(Response $page, string $component): array
    {
        $payload = $page->toResponse(request())->getData(true);

        $this->assertSame($component, $payload['component']);

        return $payload['props'];
    }
}
