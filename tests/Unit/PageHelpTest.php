<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Support\PageHelp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

/**
 * What a user page offers as help: its FAQs and its welcome modal, only in the user's locale,
 * and the welcome modal only until the user has seen it.
 */
class PageHelpTest extends HelpTestCase
{
    protected function pageRequest(string $routeName, ?int $userId = 5): Request
    {
        $request = $this->request('/genie/1/ideas', routeName: $routeName);

        if ($userId !== null) {
            $user = $this->user($userId);
            $request->setUserResolver(fn () => $user);
        }

        return $request;
    }

    public function test_a_page_offers_its_faqs_written_in_the_users_locale(): void
    {
        App::setLocale('pt-PT');

        $translated = $this->faq(
            ['en-GB' => 'How do I add an idea?', 'pt-PT' => 'Como adiciono uma ideia?'],
            ['en-GB' => '<p>Use Create.</p>', 'pt-PT' => '<p>Use Criar.</p>'],
            [GeniePage::IDEAS],
            position: 2
        );
        $this->faq(['en-GB' => 'English only'], ['en-GB' => '<p>Only English.</p>'], [GeniePage::IDEAS]);
        $this->faq(['pt-PT' => 'Sem resposta'], ['en-GB' => '<p>Answered in English only.</p>'], [GeniePage::IDEAS]);
        $this->faq(['pt-PT' => 'Noutra página'], ['pt-PT' => '<p>Métricas.</p>'], [GeniePage::METRICS]);
        $first = $this->faq(['pt-PT' => 'Primeira'], ['pt-PT' => '<p>Vem antes.</p>'], [GeniePage::IDEAS, GeniePage::METRICS], position: 1);

        $help = app(PageHelp::class)->forRequest($this->pageRequest('genie.ideas.index'));

        $this->assertSame(GeniePage::IDEAS->value, $help['page']);
        $this->assertSame([
            ['id' => $first->uuid, 'question' => 'Primeira', 'answer' => '<p>Vem antes.</p>'],
            ['id' => $translated->uuid, 'question' => 'Como adiciono uma ideia?', 'answer' => '<p>Use Criar.</p>'],
        ], $help['faqs']);
    }

    public function test_the_welcome_modal_shows_until_the_user_has_seen_it(): void
    {
        App::setLocale('en-GB');

        $welcomeModal = $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Welcome to ideas'], ['en-GB' => '<p>Hi</p>']);
        $request = $this->pageRequest('genie.ideas.index');

        $this->assertSame(
            ['id' => $welcomeModal->uuid, 'title' => 'Welcome to ideas', 'content' => '<p>Hi</p>'],
            app(PageHelp::class)->forRequest($request)['welcome']
        );

        $welcomeModal->markViewedBy(5);

        $this->assertNull(app(PageHelp::class)->forRequest($request)['welcome']);
    }

    public function test_a_welcome_modal_not_written_in_the_users_locale_is_not_shown(): void
    {
        App::setLocale('de-DE');

        $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Welcome to ideas'], ['en-GB' => '<p>Hi</p>']);

        $this->assertNull(app(PageHelp::class)->forRequest($this->pageRequest('genie.ideas.index'))['welcome']);
    }

    public function test_other_pages_and_guests_get_no_help(): void
    {
        $this->assertNull(app(PageHelp::class)->forRequest($this->pageRequest('genie.admin.faqs.index')));
        $this->assertNull(app(PageHelp::class)->forRequest($this->pageRequest('genie.ideas.index', userId: null)));
    }
}
