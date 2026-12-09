<?php

namespace App\Http\Requests\Admin;

use App\Concerns\Requests\ValidatesFaq;
use App\Models\Faq;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class UpdateFaq extends FormRequest
{
    use ValidatesFaq;

    public function rules(): array
    {
        return $this->editContentRules() + $this->faqRules();
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return $this->editContentChecks();
    }

    public function handle(): Faq
    {
        $faq = Faq::firstOrFailByUuid($this->route('faq'));

        return DB::transaction(function () use ($faq): Faq {
            $this->fillEditedContent($faq);
            $faq->position = $this->filled('position') ? $this->integer('position') : $faq->position;
            $faq->save();

            $this->syncFaqRelations($faq);

            return $faq;
        });
    }
}
