<?php

namespace App\Enums;

use App\Concerns\Enum\WithTitle;
use Illuminate\Support\Str;

/**
 * The user-facing pages the app renders itself, which FAQs and welcome modals can be assigned to.
 *
 * A page is identified by the route names that render it; pages served by the Mixpost package
 * (posts list, calendar, media…) are not listed, since their layout and shared props are the
 * package's own.
 */
enum GeniePage: string
{
    use WithTitle;

    case DASHBOARD = 'dashboard';
    case METRICS = 'metrics';
    case BRIEFING_WIZARD = 'briefing_wizard';
    case STRATEGY_OVERVIEW = 'strategy_overview';
    case STRATEGY_REVIEW = 'strategy_review';
    case STRATEGY_PRESENTATION = 'strategy_presentation';
    case IDEAS = 'ideas';
    case IDEA_EDITOR = 'idea_editor';
    case POST_EDITOR = 'post_editor';

    /**
     * The names of the routes that render the page.
     *
     * @return list<string>
     */
    public function routes(): array
    {
        return match ($this) {
            self::DASHBOARD => ['mixpost.dashboard', 'genie.dashboard.dashboard'],
            self::METRICS => ['genie.dashboard.metrics'],
            self::BRIEFING_WIZARD => ['genie.briefings.wizard'],
            self::STRATEGY_OVERVIEW => ['genie.strategies.overview'],
            self::STRATEGY_REVIEW => ['genie.strategies.step_review'],
            self::STRATEGY_PRESENTATION => ['genie.strategies.presentation'],
            self::IDEAS => ['genie.ideas.index'],
            self::IDEA_EDITOR => ['genie.ideas.create', 'genie.ideas.edit'],
            self::POST_EDITOR => ['mixpost.posts.create', 'mixpost.posts.edit'],
        };
    }

    /**
     * The page a route renders, or null when the route is not one of the listed pages.
     */
    public static function fromRoute(?string $routeName): ?self
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        foreach (self::cases() as $page) {
            if (Str::is($page->routes(), $routeName)) {
                return $page;
            }
        }

        return null;
    }

    public function title(): string
    {
        return __('genie.page_'.$this->value);
    }

    /**
     * The pages as the admin selects offer them.
     *
     * @return list<array{value: string, title: string}>
     */
    public static function forSelect(): array
    {
        return array_map(
            fn (self $page) => ['value' => $page->value, 'title' => $page->title()],
            self::cases()
        );
    }
}
