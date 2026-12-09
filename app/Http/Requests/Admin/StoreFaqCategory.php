<?php

namespace App\Http\Requests\Admin;

use App\Concerns\Requests\ValidatesFaqCategory;
use App\Models\FaqCategory;
use Illuminate\Foundation\Http\FormRequest;

class StoreFaqCategory extends FormRequest
{
    use ValidatesFaqCategory;

    public function rules(): array
    {
        return $this->createContentRules() + $this->faqCategoryRules();
    }

    /**
     * A category written in the form's locale; without an order it goes last.
     */
    public function handle(): FaqCategory
    {
        $category = new FaqCategory([
            'position' => $this->filled('position') ? $this->integer('position') : (int) FaqCategory::max('position') + 1,
        ]);

        $this->fillCreatedContent($category);
        $category->save();

        return $category;
    }
}
