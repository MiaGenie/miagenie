<?php

namespace Tests\Unit;

use App\Enums\GeniePage;
use App\Http\Requests\Admin\StoreWelcomeModal;
use App\Http\Requests\Admin\UpdateWelcomeModal;
use Illuminate\Validation\ValidationException;

/**
 * A welcome modal is written per locale and each page has at most one.
 */
class WelcomeModalRequestsTest extends HelpTestCase
{
    public function test_a_welcome_modal_is_created_for_a_page_in_the_chosen_locale(): void
    {
        $welcomeModal = $this->formRequest(StoreWelcomeModal::class, 'POST', [
            'locale' => 'pt-PT',
            'page' => GeniePage::IDEAS->value,
            'title' => 'Bem-vindo às ideias',
            'content' => '<p>Aqui nascem as publicações.</p>',
        ])->handle();

        $this->assertSame(GeniePage::IDEAS, $welcomeModal->page);
        $this->assertSame(['pt-PT'], $welcomeModal->contentLocales());
    }

    public function test_a_page_has_one_welcome_modal(): void
    {
        $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Welcome'], ['en-GB' => '<p>Hi</p>']);

        try {
            $this->formRequest(StoreWelcomeModal::class, 'POST', [
                'locale' => 'en-GB',
                'page' => GeniePage::IDEAS->value,
                'title' => 'Another welcome',
                'content' => '<p>Hi again</p>',
            ]);
            $this->fail('A second welcome modal was accepted for the page.');
        } catch (ValidationException $exception) {
            $this->assertSame(['page'], array_keys($exception->errors()));
        }
    }

    public function test_an_edit_keeps_its_own_page_and_can_move_to_a_free_one(): void
    {
        $welcomeModal = $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Welcome'], ['en-GB' => '<p>Hi</p>']);

        $input = [
            'title' => ['en-GB' => 'Welcome to ideas', 'pt-PT' => 'Bem-vindo às ideias'],
            'content' => ['en-GB' => '<p>Hi</p>', 'pt-PT' => '<p>Olá</p>'],
        ];

        $kept = $this->formRequest(UpdateWelcomeModal::class, 'PUT', $input + ['page' => GeniePage::IDEAS->value], ['welcome_modal' => $welcomeModal->uuid])->handle();
        $this->assertSame(['en-GB', 'pt-PT'], $kept->contentLocales());

        $moved = $this->formRequest(UpdateWelcomeModal::class, 'PUT', $input + ['page' => GeniePage::METRICS->value], ['welcome_modal' => $welcomeModal->uuid])->handle();
        $this->assertSame(GeniePage::METRICS, $moved->page);
    }

    public function test_an_edit_cannot_take_another_modals_page(): void
    {
        $this->welcomeModal(GeniePage::METRICS, ['en-GB' => 'Metrics'], ['en-GB' => '<p>Numbers</p>']);
        $welcomeModal = $this->welcomeModal(GeniePage::IDEAS, ['en-GB' => 'Welcome'], ['en-GB' => '<p>Hi</p>']);

        $this->expectException(ValidationException::class);

        $this->formRequest(UpdateWelcomeModal::class, 'PUT', [
            'title' => ['en-GB' => 'Welcome'],
            'content' => ['en-GB' => '<p>Hi</p>'],
            'page' => GeniePage::METRICS->value,
        ], ['welcome_modal' => $welcomeModal->uuid]);
    }
}
