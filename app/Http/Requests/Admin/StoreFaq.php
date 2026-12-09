<?php

namespace App\Http\Requests\Admin;

use App\Concerns\Requests\ValidatesFaq;
use App\Models\Faq;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

class StoreFaq extends FormRequest
{
    use ValidatesFaq;

    public function rules(): array
    {
        return $this->createContentRules() + $this->faqRules();
    }

    /**
     * A FAQ written in the form's locale; without an order it goes last.
     */
    public function handle(): Faq
    {
        return DB::transaction(function (): Faq {
            $faq = new Faq([
                'position' => $this->filled('position') ? $this->integer('position') : (int) Faq::max('position') + 1,
            ]);

            $this->fillCreatedContent($faq);
            $faq->save();

            $this->syncFaqRelations($faq);

            return $faq;
        });
    }
}
