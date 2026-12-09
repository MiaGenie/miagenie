<?php

namespace App\Http\Requests\Admin;

use App\Concerns\Requests\ValidatesWelcomeModal;
use App\Models\WelcomeModal;
use Illuminate\Foundation\Http\FormRequest;

class StoreWelcomeModal extends FormRequest
{
    use ValidatesWelcomeModal;

    public function rules(): array
    {
        return $this->createContentRules() + $this->welcomeModalRules();
    }

    /**
     * A welcome modal written in the form's locale.
     */
    public function handle(): WelcomeModal
    {
        $welcomeModal = new WelcomeModal(['page' => $this->input('page')]);

        $this->fillCreatedContent($welcomeModal);
        $welcomeModal->save();

        return $welcomeModal;
    }
}
