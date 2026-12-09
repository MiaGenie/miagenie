<?php

namespace App\Support;

use App\Enums\GeniePage;
use App\Models\Faq;
use App\Models\WelcomeModal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * The help a user page carries, shared with every page as `genie.page_help`: the FAQs of its
 * quick help ("?" button) and the welcome modal the user has not seen yet.
 *
 * Only what is written in the user's locale is offered; nothing falls back to another locale.
 */
class PageHelp
{
    /**
     * Null on pages that are not a {@see GeniePage}, or without a signed-in user.
     *
     * @return array{page: string, faqs: list<array{id: string, question: string, answer: string}>, welcome: array{id: string, title: string, content: string}|null}|null
     */
    public function forRequest(Request $request): ?array
    {
        $page = GeniePage::fromRoute($request->route()?->getName());
        $userId = $request->user()?->getAuthIdentifier();

        if ($page === null || $userId === null) {
            return null;
        }

        $locale = App::getLocale();

        return [
            'page' => $page->value,
            'faqs' => $this->faqs($page, $locale),
            'welcome' => $this->welcome($page, $locale, (int) $userId),
        ];
    }

    /**
     * @return list<array{id: string, question: string, answer: string}>
     */
    public function faqs(GeniePage $page, string $locale): array
    {
        return Faq::query()
            ->onPage($page)
            ->withContentIn($locale)
            ->ordered()
            ->get()
            ->filter(fn (Faq $faq) => $faq->hasContentIn($locale))
            ->map(fn (Faq $faq) => self::faq($faq, $locale))
            ->values()
            ->all();
    }

    /**
     * @return array{id: string, title: string, content: string}|null
     */
    public function welcome(GeniePage $page, string $locale, int $userId): ?array
    {
        $welcomeModal = WelcomeModal::query()
            ->where('page', $page->value)
            ->unseenBy($userId)
            ->withContentIn($locale)
            ->first();

        if ($welcomeModal === null || ! $welcomeModal->hasContentIn($locale)) {
            return null;
        }

        return [
            'id' => $welcomeModal->uuid,
            'title' => $welcomeModal->translationIn('title', $locale),
            'content' => $welcomeModal->translationIn('content', $locale),
        ];
    }

    /**
     * A FAQ as user pages read it, in the locale.
     *
     * @return array{id: string, question: string, answer: string}
     */
    public static function faq(Faq $faq, string $locale): array
    {
        return [
            'id' => $faq->uuid,
            'question' => $faq->translationIn('question', $locale),
            'answer' => $faq->translationIn('answer', $locale),
        ];
    }
}
