<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use Tests\TestCase;

class GeniePageTest extends TestCase
{
    public function test_each_page_is_found_by_the_routes_that_render_it(): void
    {
        $this->assertSame(GeniePage::DASHBOARD, GeniePage::fromRoute('mixpost.dashboard'));
        $this->assertSame(GeniePage::DASHBOARD, GeniePage::fromRoute('genie.dashboard.dashboard'));
        $this->assertSame(GeniePage::METRICS, GeniePage::fromRoute('genie.dashboard.metrics'));
        $this->assertSame(GeniePage::IDEAS, GeniePage::fromRoute('genie.ideas.index'));
        $this->assertSame(GeniePage::IDEA_EDITOR, GeniePage::fromRoute('genie.ideas.create'));
        $this->assertSame(GeniePage::IDEA_EDITOR, GeniePage::fromRoute('genie.ideas.edit'));
        $this->assertSame(GeniePage::POST_EDITOR, GeniePage::fromRoute('mixpost.posts.edit'));
        $this->assertSame(GeniePage::STRATEGY_PRESENTATION, GeniePage::fromRoute('genie.strategies.presentation'));
    }

    public function test_routes_that_are_not_pages_have_none(): void
    {
        $this->assertNull(GeniePage::fromRoute(null));
        $this->assertNull(GeniePage::fromRoute(''));
        $this->assertNull(GeniePage::fromRoute('genie.ideas.update'));
        $this->assertNull(GeniePage::fromRoute('mixpost.posts.index'));
        $this->assertNull(GeniePage::fromRoute('genie.admin.faqs.index'));
    }

    public function test_every_route_belongs_to_one_page_only(): void
    {
        $routes = array_merge(...array_map(fn (GeniePage $page) => $page->routes(), GeniePage::cases()));

        $this->assertSame($routes, array_values(array_unique($routes)));
    }

    public function test_the_select_lists_every_page_with_its_translated_title(): void
    {
        $options = GeniePage::forSelect();

        $this->assertSame(array_column(GeniePage::cases(), 'value'), array_column($options, 'value'));

        foreach ($options as $option) {
            $this->assertStringStartsNotWith('genie.page_', $option['title']);
        }

        $this->assertSame('Ideas', GeniePage::IDEAS->title());
    }
}
