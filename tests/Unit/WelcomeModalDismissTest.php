<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Http\Controllers\Workspace\WelcomeModalsController;
use App\Models\User;
use App\Models\WelcomeModal;

/**
 * Closing a welcome modal marks it seen; "dismiss all" marks every existing modal seen.
 */
class WelcomeModalDismissTest extends HelpTestCase
{
    protected function dismiss(WelcomeModal $welcomeModal, User $user, bool $all = false): void
    {
        $request = $this->request(
            "/genie/1/welcome-modals/{$welcomeModal->uuid}/dismiss",
            $all ? ['all' => true] : [],
            parameters: ['welcomeModal' => $welcomeModal->uuid],
            method: 'POST'
        );
        $request->setUserResolver(fn () => $user);

        (new WelcomeModalsController)->dismiss($request);
    }

    public function test_closing_a_modal_marks_only_it_seen_by_that_user(): void
    {
        $ideas = $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Ideas'], ['en-GB' => '<p>Hi</p>']);
        $metrics = $this->welcomeModal(GeniePage::METRICS, ['en-GB' => 'Metrics'], ['en-GB' => '<p>Hi</p>']);
        $user = $this->user(5);
        $other = $this->user(6);

        $this->dismiss($ideas, $user);
        $this->dismiss($ideas, $user);

        $this->assertSame([$metrics->id], WelcomeModal::query()->unseenBy($user->id)->pluck('id')->all());
        $this->assertSame([$ideas->id, $metrics->id], WelcomeModal::query()->unseenBy($other->id)->pluck('id')->all());
        $this->assertSame(1, $ideas->viewers()->count());
    }

    public function test_dismissing_all_marks_every_modal_seen(): void
    {
        $ideas = $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Ideas'], ['en-GB' => '<p>Hi</p>']);
        $metrics = $this->welcomeModal(GeniePage::METRICS, ['en-GB' => 'Metrics'], ['en-GB' => '<p>Hi</p>']);
        $user = $this->user(5);

        $metrics->markViewedBy($user->id);

        $this->dismiss($ideas, $user, all: true);

        $this->assertSame([], WelcomeModal::query()->unseenBy($user->id)->pluck('id')->all());
        $this->assertNotNull($ideas->viewers()->first()->pivot->viewed_at);
    }
}
