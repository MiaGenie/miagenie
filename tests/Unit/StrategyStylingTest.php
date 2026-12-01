<?php

namespace Tests\Unit;

use App\Concerns\Requests\ValidatesStrategyStyling;
use App\Enums\FormFieldType;
use App\Enums\StrategyBlock;
use App\Enums\StrategyGroupLayout;
use App\Enums\StrategySection;
use App\Enums\StrategyStyle;
use App\Enums\StrategyStyleCategory;
use App\Enums\SubFieldType;
use App\Enums\VersionGroupType;
use App\Http\Requests\Admin\StoreVersionField;
use App\Http\Requests\Admin\UpdateVersionField;
use App\Rules\StrategyStyleTokens;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * The strategy styling vocabulary — sub-field blocks, section blocks and style tokens — and how
 * the field forms validate and store it. The suite has no migrated database, so the version the
 * forms look up and the fields table their unique code name rule reads are built in memory.
 */
class StrategyStylingTest extends TestCase
{
    protected const VERSION = 'version-uuid';

    protected const FIELD = 'field-uuid';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.strategy_styling', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'strategy_styling');

        Schema::create('genie_versions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->timestamps();
        });

        Schema::create('genie_version_fields', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid');
            $table->unsignedBigInteger('version_id');
            $table->tinyInteger('group_type');
            $table->string('code_name');
            $table->timestamps();
        });

        DB::table('genie_versions')->insert(['id' => 1, 'uuid' => self::VERSION]);
        DB::table('genie_version_fields')->insert([
            'id' => 1,
            'uuid' => self::FIELD,
            'version_id' => 1,
            'group_type' => VersionGroupType::STRATEGIES->value,
            'code_name' => 'big_idea',
        ]);
    }

    /**
     * A strategy field form that is valid apart from what a test overrides, bound to the admin
     * route it is posted to.
     *
     * @param  class-string<FormRequest>  $form
     * @param  array<string, mixed>  $input
     */
    protected function request(array $input = [], string $form = StoreVersionField::class): FormRequest
    {
        $update = $form === UpdateVersionField::class;
        $uri = 'genie/admin/versions/'.self::VERSION.'/fields'.($update ? '/'.self::FIELD : '');

        $request = $form::create($uri, $update ? 'PUT' : 'POST', array_merge([
            'group_type' => VersionGroupType::STRATEGIES->value,
            'field_type' => FormFieldType::JSON_SCHEMA->value,
            'name' => 'Big idea',
            'code_name' => $update ? 'big_idea' : 'brand_story',
            'options' => [[]],
            'sub_fields' => [],
        ], $input));

        $route = (new Route($update ? 'PUT' : 'POST', 'genie/admin/versions/{version}/fields'.($update ? '/{field}' : ''), []))
            ->bind($request);

        $request->setRouteResolver(fn () => $route);
        $request->setContainer($this->app)->setRedirector($this->app['redirect']);

        return $request;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, list<string>>
     */
    protected function errors(array $input, string $form = StoreVersionField::class): array
    {
        try {
            $this->request($input, $form)->validateResolved();
        } catch (ValidationException $exception) {
            return $exception->errors();
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  class-string<FormRequest>  $form
     * @return array{block: string|null, class: string|null}
     */
    protected function attributes(array $input, string $form = StoreVersionField::class): array
    {
        $request = $this->request($input, $form);
        $request->validateResolved();

        return (fn () => $this->stylingAttributes())->call($request);
    }

    /**
     * @param  array<int, array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    protected function subField(string $codeName, SubFieldType $type, ?string $block = null, array $children = []): array
    {
        return [
            'name' => ucfirst($codeName),
            'sub_code_name' => $codeName,
            'type' => (string) $type->value,
            'block' => $block,
            'children' => $children,
        ];
    }

    protected function passesTokens(mixed $value): bool
    {
        return Validator::make(['class' => $value], ['class' => ['nullable', new StrategyStyleTokens]])->passes();
    }

    public function test_each_block_fits_its_own_shape_only(): void
    {
        $string = [SubFieldType::STRING];
        $boolean = [SubFieldType::BOOLEAN];

        $this->assertTrue(StrategyBlock::STACK->fits(SubFieldType::OBJECT, $string));
        $this->assertTrue(StrategyBlock::CARDS->fits(SubFieldType::OBJECT, $string));
        $this->assertTrue(StrategyBlock::CHOICES->fits(SubFieldType::OBJECT, [SubFieldType::BOOLEAN, SubFieldType::BOOLEAN]));
        $this->assertFalse(StrategyBlock::CHOICES->fits(SubFieldType::OBJECT, [SubFieldType::BOOLEAN, SubFieldType::STRING]));
        $this->assertFalse(StrategyBlock::CHOICES->fits(SubFieldType::OBJECT, []));

        $this->assertTrue(StrategyBlock::BULLETS->fits(SubFieldType::ARRAY, []));
        $this->assertFalse(StrategyBlock::BULLETS->fits(SubFieldType::ARRAY, $string));
        $this->assertTrue(StrategyBlock::NUMBERED_CARDS->fits(SubFieldType::ARRAY, $string));
        $this->assertFalse(StrategyBlock::NUMBERED_CARDS->fits(SubFieldType::ARRAY, []));

        $this->assertTrue(StrategyBlock::CHECKBOX->fits(SubFieldType::BOOLEAN, []));
        $this->assertTrue(StrategyBlock::TEXT->fits(SubFieldType::STRING, []));

        $this->assertFalse(StrategyBlock::TEXT->fits(SubFieldType::BOOLEAN, []));
        $this->assertFalse(StrategyBlock::CARDS->fits(SubFieldType::ARRAY, $boolean));
    }

    public function test_each_mockup_block_fits_its_own_shape_only(): void
    {
        $string = [SubFieldType::STRING];

        $this->assertTrue(StrategyBlock::HERO->fits(SubFieldType::STRING, []));
        $this->assertFalse(StrategyBlock::HERO->fits(SubFieldType::ARRAY, []));

        foreach ([StrategyBlock::CHIPS, StrategyBlock::TILES, StrategyBlock::HIGHLIGHTS] as $block) {
            $this->assertTrue($block->fits(SubFieldType::ARRAY, []), $block->name);
            $this->assertFalse($block->fits(SubFieldType::ARRAY, $string), $block->name);
            $this->assertFalse($block->fits(SubFieldType::STRING, []), $block->name);
        }

        foreach ([StrategyBlock::SWATCHES, StrategyBlock::ACCORDION, StrategyBlock::TIMELINE, StrategyBlock::TABS] as $block) {
            $this->assertTrue($block->fits(SubFieldType::ARRAY, $string), $block->name);
            $this->assertFalse($block->fits(SubFieldType::ARRAY, []), $block->name);
            $this->assertFalse($block->fits(SubFieldType::OBJECT, $string), $block->name);
        }

        foreach ([StrategyBlock::QUADRANTS, StrategyBlock::COLUMNS, StrategyBlock::COLLAPSIBLE] as $block) {
            $this->assertTrue($block->fits(SubFieldType::OBJECT, [SubFieldType::ARRAY, SubFieldType::STRING]), $block->name);
            $this->assertFalse($block->fits(SubFieldType::ARRAY, $string), $block->name);
        }
    }

    public function test_the_option_blocks_fit_a_value_or_a_list_of_values_with_options(): void
    {
        foreach ([StrategyBlock::OPTIONS, StrategyBlock::SELECT] as $block) {
            $this->assertTrue($block->fits(SubFieldType::STRING, [], true), $block->name);
            $this->assertTrue($block->fits(SubFieldType::ARRAY, [], true), $block->name);

            $this->assertFalse($block->fits(SubFieldType::STRING, []), $block->name);
            $this->assertFalse($block->fits(SubFieldType::ARRAY, [SubFieldType::STRING], true), $block->name);
            $this->assertFalse($block->fits(SubFieldType::BOOLEAN, [], true), $block->name);
        }

        // The other blocks take a value with options as they take any other.
        $this->assertTrue(StrategyBlock::HERO->fits(SubFieldType::STRING, [], true));
        $this->assertTrue(StrategyBlock::CHIPS->fits(SubFieldType::ARRAY, [], true));
    }

    public function test_a_row_reads_its_options_from_the_form_or_an_export(): void
    {
        $priority = [...$this->subField('priority', SubFieldType::STRING, 'select'), 'enum_values' => ['High', 'Low']];

        $this->assertSame(StrategyBlock::SELECT, StrategyBlock::forRow($priority));
        $this->assertSame(StrategyBlock::SELECT, StrategyBlock::forRow([...$priority, 'enum_values' => ['en-GB' => ['High', 'Low']]]));

        $this->assertNull(StrategyBlock::forRow([...$priority, 'enum_values' => []]));
        $this->assertNull(StrategyBlock::forRow([...$priority, 'enum_values' => ['en-GB' => null]]));
        $this->assertNull(StrategyBlock::forRow([...$priority, 'enum_values' => ['', null]]));
    }

    public function test_an_option_block_without_options_is_refused_at_any_depth(): void
    {
        $actions = $this->subField('actions', SubFieldType::ARRAY, null, [
            [...$this->subField('priority', SubFieldType::STRING, 'select'), 'enum_values' => ['High', 'Low']],
            $this->subField('owner', SubFieldType::STRING, 'options'),
        ]);

        $errors = $this->errors(['sub_fields' => [$actions]]);

        $this->assertArrayNotHasKey('sub_fields.0.children.0.block', $errors);
        $this->assertArrayHasKey('sub_fields.0.children.1.block', $errors);
    }

    public function test_the_editor_is_offered_every_block_with_what_it_fits(): void
    {
        $editor = StrategyBlock::forEditor()->keyBy('value');

        $this->assertCount(count(StrategyBlock::cases()), $editor);
        $this->assertSame([SubFieldType::ARRAY->value], $editor['accordion']['types']);
        $this->assertTrue($editor['accordion']['requiresChildren']);
        $this->assertFalse($editor['chips']['requiresChildren']);
        $this->assertNull($editor['collapsible']['requiresChildren']);
        $this->assertSame([SubFieldType::STRING->value], $editor['hero']['types']);
        $this->assertSame([SubFieldType::STRING->value, SubFieldType::ARRAY->value], $editor['select']['types']);
        $this->assertTrue($editor['select']['requiresEnum']);
        $this->assertFalse($editor['hero']['requiresEnum']);
    }

    public function test_a_posted_row_resolves_its_block_from_its_type_and_children(): void
    {
        $title = $this->subField('title', SubFieldType::STRING);

        $this->assertSame(StrategyBlock::NUMBERED_CARDS, StrategyBlock::forRow($this->subField('pillars', SubFieldType::ARRAY, 'numbered_cards', [$title])));
        $this->assertNull(StrategyBlock::forRow($this->subField('pillars', SubFieldType::ARRAY, 'bullets', [$title])));
        $this->assertNull(StrategyBlock::forRow($this->subField('about', SubFieldType::STRING, 'group')));
        $this->assertNull(StrategyBlock::forRow($this->subField('about', SubFieldType::STRING)));

        // Children a string type still posts are ignored, as the save ignores them.
        $this->assertSame(StrategyBlock::TEXT, StrategyBlock::forRow($this->subField('about', SubFieldType::STRING, 'text', [$title])));
    }

    public function test_sanitize_keeps_the_first_known_token_of_each_category(): void
    {
        $this->assertSame(
            'strategy-tone-cyan strategy-animate-fade-in',
            StrategyStyle::sanitize('  strategy-tone-cyan text-red-500 strategy-tone-orange   strategy-animate-fade-in '),
        );
        $this->assertNull(StrategyStyle::sanitize('text-red-500 group'));
        $this->assertNull(StrategyStyle::sanitize(''));
        $this->assertNull(StrategyStyle::sanitize(null));
    }

    public function test_every_category_offers_its_tokens_to_the_editor(): void
    {
        $editor = StrategyStyle::forEditor();

        $this->assertSame(
            array_map(fn (StrategyStyleCategory $category) => $category->value, StrategyStyleCategory::cases()),
            $editor->pluck('category')->all(),
        );
        $this->assertSame(
            count(StrategyStyle::cases()),
            $editor->sum(fn (array $group) => count($group['options'])),
        );
    }

    public function test_the_token_rule_accepts_one_known_token_per_category(): void
    {
        $this->assertTrue($this->passesTokens('strategy-tone-orange strategy-emphasis-highlight strategy-animate-slide-up'));
        $this->assertTrue($this->passesTokens(null));
        $this->assertTrue($this->passesTokens(''));

        $this->assertFalse($this->passesTokens('strategy-tone-orange text-red-500'));
        $this->assertFalse($this->passesTokens('strategy-tone-orange strategy-tone-cyan'));
        $this->assertFalse($this->passesTokens(['strategy-tone-orange']));
    }

    public function test_the_mockup_tokens_are_tones_and_an_emphasis(): void
    {
        foreach (['lilac', 'pink', 'blue', 'green', 'red', 'amber', 'neutral', 'multi'] as $tone) {
            $this->assertSame(StrategyStyleCategory::TONE, StrategyStyle::from('strategy-tone-'.$tone)->category(), $tone);
        }

        $this->assertSame(StrategyStyleCategory::EMPHASIS, StrategyStyle::EMPHASIS_CALLOUT->category());
        $this->assertTrue($this->passesTokens('strategy-tone-amber strategy-emphasis-callout'));
        $this->assertFalse($this->passesTokens('strategy-tone-multi strategy-tone-green'));
    }

    public function test_a_strategy_field_may_merge_into_the_previous_section(): void
    {
        $this->assertSame(['block' => 'merged', 'class' => null], $this->attributes(['block' => 'merged']));
        $this->assertSame(['block' => 'merged', 'class' => null], $this->attributes(['block' => 'merged'], UpdateVersionField::class));
    }

    public function test_a_strategy_field_may_join_the_group_above(): void
    {
        $this->assertSame(['block' => 'grouped', 'class' => null], $this->attributes(['block' => 'grouped']));
        $this->assertSame(['block' => 'grouped', 'class' => null], $this->attributes(['block' => 'grouped'], UpdateVersionField::class));
    }

    public function test_a_visual_field_picks_a_group_layout_rather_than_a_section(): void
    {
        $visual = ['field_type' => FormFieldType::VISUAL->value, 'sub_fields' => null];

        foreach (StrategyGroupLayout::cases() as $layout) {
            $this->assertSame(
                ['block' => $layout->value, 'class' => 'strategy-tone-cyan'],
                $this->attributes([...$visual, 'block' => $layout->value, 'class' => 'strategy-tone-cyan']),
                $layout->name,
            );
        }

        $this->assertArrayHasKey('block', $this->errors([...$visual, 'block' => 'feature']));
        $this->assertArrayHasKey('block', $this->errors(['block' => 'tiles']));
    }

    public function test_the_block_a_field_may_store_depends_on_its_type(): void
    {
        $this->assertSame('tiles', StrategySection::blockFor(FormFieldType::VISUAL, 'tiles'));
        $this->assertNull(StrategySection::blockFor(FormFieldType::VISUAL, 'grouped'));
        $this->assertSame('grouped', StrategySection::blockFor(FormFieldType::JSON_SCHEMA, 'grouped'));
        $this->assertNull(StrategySection::blockFor(FormFieldType::JSON_SCHEMA, 'accordion'));
        $this->assertSame('feature', StrategySection::blockFor(null, 'feature'));
        $this->assertNull(StrategySection::blockFor(FormFieldType::VISUAL, null));
    }

    public function test_a_strategy_field_stores_its_section_and_style_tokens(): void
    {
        $input = ['block' => 'feature', 'class' => 'strategy-animate-fade-in  strategy-tone-orange'];

        $expected = ['block' => 'feature', 'class' => 'strategy-animate-fade-in strategy-tone-orange'];

        $this->assertSame($expected, $this->attributes($input));
        $this->assertSame($expected, $this->attributes($input, UpdateVersionField::class));
    }

    public function test_a_briefing_field_stores_no_styling(): void
    {
        $input = [
            'group_type' => VersionGroupType::BRIEFINGS->value,
            'block' => 'feature',
            'class' => 'strategy-tone-orange',
        ];

        $this->assertSame(['block' => null, 'class' => null], $this->attributes($input));
        $this->assertSame(['block' => null, 'class' => null], $this->attributes($input, UpdateVersionField::class));
    }

    public function test_a_form_without_styling_stores_none(): void
    {
        $this->assertSame(['block' => null, 'class' => null], $this->attributes([]));
        $this->assertSame(['block' => null, 'class' => null], $this->attributes(['block' => '', 'class' => '']));
    }

    public function test_an_unknown_section_or_style_is_refused(): void
    {
        $this->assertArrayHasKey('block', $this->errors(['block' => 'group']));
        $this->assertArrayHasKey('block', $this->errors(['block' => 'cards']));
        $this->assertArrayHasKey('class', $this->errors(['class' => 'bg-red-50']));
        $this->assertArrayHasKey('class', $this->errors(['class' => 'strategy-tone-orange strategy-tone-cyan'], UpdateVersionField::class));
    }

    public function test_a_sub_field_block_must_fit_at_any_depth(): void
    {
        $nested = $this->subField('tone_of_voice', SubFieldType::OBJECT, 'cards', [
            $this->subField('dos', SubFieldType::ARRAY, 'bullets'),
            $this->subField('pillars', SubFieldType::ARRAY, 'bullets', [
                $this->subField('title', SubFieldType::STRING),
            ]),
        ]);

        $errors = $this->errors(['sub_fields' => [$nested]]);

        $this->assertArrayNotHasKey('sub_fields.0.block', $errors);
        $this->assertArrayNotHasKey('sub_fields.0.children.0.block', $errors);
        $this->assertArrayHasKey('sub_fields.0.children.1.block', $errors);
    }

    public function test_a_sub_field_block_for_another_type_or_an_unknown_one_is_refused(): void
    {
        $errors = $this->errors(['sub_fields' => [
            $this->subField('about', SubFieldType::STRING, 'checkbox'),
            $this->subField('dos', SubFieldType::ARRAY, 'group'),
        ]]);

        $this->assertArrayHasKey('sub_fields.0.block', $errors);
        $this->assertArrayHasKey('sub_fields.1.block', $errors);
    }

    public function test_sub_field_style_tokens_are_validated(): void
    {
        $about = $this->subField('about', SubFieldType::STRING);

        $this->assertArrayNotHasKey('sub_fields.0.class', $this->errors(['sub_fields' => [[...$about, 'class' => 'strategy-emphasis-highlight']]]));
        $this->assertArrayHasKey('sub_fields.0.class', $this->errors(['sub_fields' => [[...$about, 'class' => 'font-bold']]]));
    }

    public function test_a_sub_field_icon_is_a_picked_icon_name_with_its_path(): void
    {
        $nested = fn (array $icon) => ['sub_fields' => [
            $this->subField('competitors', SubFieldType::ARRAY, null, [
                [...$this->subField('insights', SubFieldType::STRING), ...$icon],
            ]),
        ]];

        $errors = $this->errors($nested(['icon' => 'mdi:lightbulb-outline', 'icon_path' => 'M12 2A7 7 0 0 0 5 9Z']));

        $this->assertArrayNotHasKey('sub_fields.0.children.0.icon', $errors);
        $this->assertArrayNotHasKey('sub_fields.0.children.0.icon_path', $errors);

        $this->assertArrayHasKey('sub_fields.0.children.0.icon', $this->errors($nested(['icon' => 'instagram', 'icon_path' => 'M0 0Z'])));
        $this->assertArrayHasKey('sub_fields.0.children.0.icon_path', $this->errors($nested(['icon' => 'mdi:lightbulb-outline'])));
        $this->assertArrayHasKey('sub_fields.0.children.0.icon_path', $this->errors($nested(['icon' => 'mdi:lightbulb-outline', 'icon_path' => '<script>'])));
    }

    public function test_only_the_strategy_group_supports_styling(): void
    {
        foreach (VersionGroupType::cases() as $groupType) {
            $this->assertSame($groupType === VersionGroupType::STRATEGIES, $groupType->supportsStyling(), $groupType->name);
        }
    }

    public function test_both_field_forms_validate_the_styling(): void
    {
        $this->assertContains(ValidatesStrategyStyling::class, class_uses(StoreVersionField::class));
        $this->assertContains(ValidatesStrategyStyling::class, class_uses(UpdateVersionField::class));
    }
}
