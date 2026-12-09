<?php

namespace App\Http\Requests\Admin;

use App\Concerns\Requests\ValidatesWelcomeModal;
use App\Models\WelcomeModal;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWelcomeModal extends FormRequest
{
    use ValidatesWelcomeModal;

    protected ?WelcomeModal $welcomeModal = null;

    public function rules(): array
    {
        return $this->editContentRules() + $this->welcomeModalRules($this->welcomeModal()->id);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return $this->editContentChecks();
    }

    public function welcomeModal(): WelcomeModal
    {
        return $this->welcomeModal ??= WelcomeModal::firstOrFailByUuid($this->route('welcome_modal'));
    }

    public function handle(): WelcomeModal
    {
        $welcomeModal = $this->welcomeModal();

        $this->fillEditedContent($welcomeModal);
        $welcomeModal->page = $this->input('page');
        $welcomeModal->save();

        return $welcomeModal;
    }
}
