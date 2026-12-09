<?php

namespace App\Http\Requests\Admin;

use App\Concerns\Requests\ValidatesFaqCategory;
use App\Models\FaqCategory;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFaqCategory extends FormRequest
{
    use ValidatesFaqCategory;

    public function rules(): array
    {
        return $this->editContentRules() + $this->faqCategoryRules();
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return $this->editContentChecks();
    }

    public function handle(): FaqCategory
    {
        $category = FaqCategory::firstOrFailByUuid($this->route('faq_category'));

        $this->fillEditedContent($category);
        $category->position = $this->filled('position') ? $this->integer('position') : $category->position;
        $category->save();

        return $category;
    }
}
