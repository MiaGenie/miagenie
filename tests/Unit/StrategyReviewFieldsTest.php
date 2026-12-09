<?php

namespace Tests\Unit;

use App\Enums\FormFieldType;
use App\Enums\VersionGroupType;
use App\Http\Controllers\Workspace\StrategyPresentationController;
use App\Models\AiRun;
use App\Models\Rule;
use App\Models\VersionField;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

class StrategyReviewFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.connections.strategy_review_fields', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('database.default', 'strategy_review_fields');

        Schema::create('genie_version_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('version_id');
            $table->tinyInteger('group_type');
            $table->json('name');
            $table->string('code_name');
            $table->integer('position');
            $table->boolean('hidden')->default(false);
            $table->tinyInteger('field_type')->default(FormFieldType::JSON_SCHEMA->value);
        });
    }

    protected function tearDown(): void
    {
        DB::purge('strategy_review_fields');

        parent::tearDown();
    }

    protected function field(string $codeName, int $position, int $versionId = 1, bool $hidden = false): void
    {
        VersionField::query()->insert([
            'version_id' => $versionId,
            'group_type' => VersionGroupType::STRATEGIES->value,
            'name' => json_encode(['en-GB' => $codeName]),
            'code_name' => $codeName,
            'position' => $position,
            'hidden' => $hidden,
        ]);
    }

    /**
     * @return array<int, string>
     */
    protected function presentedCodeNames(int $versionId = 1): array
    {
        $fields = new ReflectionMethod(StrategyPresentationController::class, 'presentedFields')
            ->invoke(new StrategyPresentationController, $versionId);

        return array_column($fields, 'code_name');
    }

    /**
     * @param  array<int, string>  $codeNames
     * @return array<int, string>
     */
    protected function reviewedCodeNames(array $codeNames): array
    {
        $run = (new AiRun)->setRelation('rule', new Rule(['version_id' => 1]));

        $fields = new ReflectionMethod(StrategyPresentationController::class, 'reviewFields')
            ->invoke(new StrategyPresentationController, $run, $codeNames);

        return array_column($fields, 'code_name');
    }

    public function test_fields_follow_the_version_order_rather_than_the_step_output_order(): void
    {
        $this->field('secondary_goals', 6);
        $this->field('main_goal', 5);

        $this->assertSame(
            ['main_goal', 'secondary_goals'],
            $this->reviewedCodeNames(['secondary_goals', 'main_goal'])
        );
    }

    public function test_only_the_step_outputs_of_the_runs_version_are_listed(): void
    {
        $this->field('main_goal', 5);
        $this->field('big_idea', 1);
        $this->field('secondary_goals', 0, versionId: 2);

        $this->assertSame(['main_goal'], $this->reviewedCodeNames(['main_goal', 'secondary_goals']));
    }

    public function test_a_hidden_field_is_reviewed_but_not_presented(): void
    {
        // The digital channels are reviewed because later steps write a guideline per channel.
        $this->field('digital_channels', 2, hidden: true);
        $this->field('main_goal', 1);

        $this->assertSame(['digital_channels'], $this->reviewedCodeNames(['digital_channels']));
        $this->assertSame(['main_goal'], $this->presentedCodeNames());
    }

    public function test_the_presentation_lists_its_versions_fields_in_order(): void
    {
        $this->field('secondary_goals', 6);
        $this->field('main_goal', 5);
        $this->field('big_idea', 1, versionId: 2);

        $this->assertSame(['main_goal', 'secondary_goals'], $this->presentedCodeNames());
    }

    public function test_a_visual_field_is_presented_as_the_head_of_a_group(): void
    {
        $this->field('digital_channels_guidelines', 24);
        $this->field('instagram_guidelines', 25);
        VersionField::query()->toBase()->where('code_name', 'digital_channels_guidelines')->update(['field_type' => FormFieldType::VISUAL->value]);

        $fields = new ReflectionMethod(StrategyPresentationController::class, 'presentedFields')
            ->invoke(new StrategyPresentationController, 1);

        $this->assertSame(
            ['digital_channels_guidelines' => true, 'instagram_guidelines' => false],
            array_column($fields, 'is_group', 'code_name'),
        );
    }
}
