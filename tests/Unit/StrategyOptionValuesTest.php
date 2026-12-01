<?php

namespace Tests\Unit;

use App\Rules\StrategyOptionValues;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * Saved strategy content against the options of the compiled page schemas.
 */
class StrategyOptionValuesTest extends TestCase
{
    /**
     * Shaped as StepSchemaBuilder compiles them: optional properties are a union with null, a
     * string's options are its enum and a list of strings carries them on its items.
     *
     * @return array<string, mixed>
     */
    protected function schemas(): array
    {
        return [
            'sprints' => [
                'type' => 'object',
                'title' => 'Sprints',
                'properties' => [
                    'actions' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'action' => ['type' => 'string', 'title' => 'Action'],
                                'priority' => ['type' => ['string', 'null'], 'title' => 'Priority', 'enum' => ['Critical', 'High', 'Medium']],
                            ],
                        ],
                    ],
                ],
            ],
            'content_types' => [
                'type' => 'array',
                'title' => 'Content types',
                'items' => ['type' => 'string', 'enum' => ['FAQ', 'Tutorial', 'Case study']],
            ],
            'summary' => ['type' => 'string', 'title' => 'Summary'],
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     * @param  array<string, mixed>  $stored
     * @return array<int, string>
     */
    protected function errors(array $content, array $stored = []): array
    {
        return Validator::make(
            ['content' => $content],
            ['content' => [new StrategyOptionValues($this->schemas(), $stored)]],
        )->errors()->get('content');
    }

    /**
     * @param  array<int, string|null>  $priorities
     * @return array<string, mixed>
     */
    protected function sprints(array $priorities): array
    {
        return ['actions' => array_map(fn (?string $priority) => ['action' => 'Do it', 'priority' => $priority], $priorities)];
    }

    public function test_values_from_their_lists_pass(): void
    {
        $this->assertSame([], $this->errors([
            'sprints' => $this->sprints(['Critical', 'Medium']),
            'content_types' => ['FAQ', 'Case study'],
            'summary' => 'Anything the customer writes',
        ]));
    }

    public function test_a_new_value_outside_the_list_is_refused(): void
    {
        $errors = $this->errors(['sprints' => $this->sprints(['Urgent'])]);

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('Urgent', $errors[0]);
        $this->assertStringContainsString('Priority', $errors[0]);
    }

    public function test_a_list_item_outside_the_list_is_refused(): void
    {
        $errors = $this->errors(['content_types' => ['FAQ', 'Webinar']]);

        $this->assertCount(1, $errors);
        $this->assertStringContainsString('Webinar', $errors[0]);
        $this->assertStringContainsString('Content types', $errors[0]);
    }

    public function test_an_old_value_the_strategy_already_holds_is_let_through(): void
    {
        $stored = ['sprints' => $this->sprints(['Legacy', 'High']), 'content_types' => ['Webinar']];

        // The first action was removed, so the old value moved up a place; it is still not new.
        $this->assertSame([], $this->errors(['sprints' => $this->sprints(['High', 'Legacy']), 'content_types' => ['Webinar', 'FAQ']], $stored));

        $this->assertCount(1, $this->errors(['sprints' => $this->sprints(['Other'])], $stored));
    }

    public function test_an_empty_optional_value_and_unknown_fields_are_ignored(): void
    {
        $this->assertSame([], $this->errors([
            'sprints' => $this->sprints([null]),
            'not_a_field' => 'Anything',
        ]));
    }

    public function test_a_value_of_the_wrong_shape_is_left_to_the_save(): void
    {
        $this->assertSame([], $this->errors(['sprints' => 'not an object', 'content_types' => 'FAQ']));
    }
}
