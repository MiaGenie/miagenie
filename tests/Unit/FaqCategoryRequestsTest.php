<?php

namespace Tests\Unit;

use App\Http\Requests\Admin\StoreFaqCategory;
use App\Http\Requests\Admin\UpdateFaqCategory;
use Illuminate\Validation\ValidationException;

/**
 * A category needs a name in each locale it is written in; its description is optional.
 */
class FaqCategoryRequestsTest extends HelpTestCase
{
    public function test_a_category_is_created_without_a_description(): void
    {
        $category = $this->formRequest(StoreFaqCategory::class, 'POST', ['locale' => 'fr-FR', 'name' => 'Premiers pas'])->handle();

        $this->assertSame(['fr-FR'], $category->contentLocales());
        $this->assertSame('', $category->translationIn('description', 'fr-FR'));
        $this->assertSame(1, $category->position);
    }

    public function test_a_locale_with_a_description_needs_a_name(): void
    {
        $category = $this->category(['en-GB' => 'Getting started']);

        try {
            $this->formRequest(UpdateFaqCategory::class, 'PUT', [
                'name' => ['en-GB' => 'Getting started', 'pt-PT' => null],
                'description' => ['pt-PT' => 'Como começar'],
            ], ['faq_category' => $category->uuid]);
            $this->fail('A description without a name was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(['name.pt-PT'], array_keys($exception->errors()));
        }
    }

    public function test_an_edit_writes_names_and_descriptions(): void
    {
        $category = $this->category(['en-GB' => 'Getting started']);

        $category = $this->formRequest(UpdateFaqCategory::class, 'PUT', [
            'name' => ['en-GB' => 'Getting started', 'pt-PT' => 'Primeiros passos'],
            'description' => ['pt-PT' => 'Como começar'],
            'position' => 3,
        ], ['faq_category' => $category->uuid])->handle();

        $this->assertSame(['en-GB', 'pt-PT'], $category->contentLocales());
        $this->assertSame('Como começar', $category->translationIn('description', 'pt-PT'));
        $this->assertSame(3, $category->position);
    }
}
