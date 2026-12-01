<?php

namespace App\Genie\Strategy;

use App\Enums\BriefingStatus;
use App\Enums\RunStatus;
use App\Enums\StrategyStatus;
use App\Models\Briefing;
use App\Models\Strategy;
use App\Models\WorkspaceVersion;
use Inovector\Mixpost\Facades\WorkspaceManager;

/**
 * Where the current workspace stands on its way to an approved strategy.
 *
 * Shared by the strategy overview, which shows only what the stage needs, and the dashboard, which
 * points the customer at the next thing to do. The stage follows the newest strategy and its own
 * run: ideas and posts runs are newer than the strategy run and carry its strategy too, so the
 * newest run of any kind would not do.
 */
class StrategyStage
{
    /**
     * A strategy waiting for approval or approved is past every earlier stage, whatever the
     * briefing says now. Otherwise the briefing comes first, then the generation. A strategy an
     * admin asked to regenerate is OPEN without a run, which reads as "generate" just like a
     * workspace that never had one.
     *
     * @return 'briefing'|'generate'|'running'|'review'|'error'|'approval'|'approved'
     */
    public function for(?Strategy $strategy): string
    {
        if ($strategy?->status === StrategyStatus::APPROVED) {
            return 'approved';
        }

        if ($strategy?->status === StrategyStatus::PENDING_APPROVAL) {
            return 'approval';
        }

        if (! $this->briefing()['complete']) {
            return 'briefing';
        }

        if (! $strategy || $strategy->awaitsGeneration()) {
            return 'generate';
        }

        $run = $strategy->aiRun;

        return match (true) {
            $run?->status === RunStatus::ERROR || $strategy->status === StrategyStatus::ERROR => 'error',
            $run?->status === RunStatus::PENDING_REVIEW || $strategy->status === StrategyStatus::PENDING_REVIEW => 'review',
            default => 'running',
        };
    }

    /**
     * Only a finished strategy is presented: one waiting for approval, or approved.
     */
    public function isPresentable(?Strategy $strategy): bool
    {
        return $strategy?->status === StrategyStatus::PENDING_APPROVAL
            || $strategy?->status === StrategyStatus::APPROVED;
    }

    /**
     * A briefing counts as complete once the customer has finished it in the wizard. The answers
     * alone cannot say so: the wizard drafts every question on the way through, so a briefing whose
     * fields are all filled may still be one the customer never chose to submit.
     *
     * `missing` is what the wizard's own Finish is held back by — the genie-required fields — so the
     * names listed here are the ones actually standing between the customer and that button.
     *
     * @return array{exists: bool, complete: bool, missing: array<int, string>}
     */
    public function briefing(): array
    {
        $briefing = Briefing::latest('id')->first();

        $required = WorkspaceVersion::where('workspace_id', WorkspaceManager::current()->id)
            ->with(['version' => ['briefings']])
            ->firstOrFail()
            ->version
            ->briefings
            ->where('genie_required', true);

        $content = $briefing?->content ?? [];

        $missing = $required
            ->filter(fn ($field) => $this->isBlankAnswer($content[$field->code_name] ?? null))
            ->map(fn ($field) => $field->name)
            ->values()
            ->all();

        return [
            'exists' => (bool) $briefing,
            'complete' => $briefing?->status === BriefingStatus::COMPLETE && $missing === [],
            'missing' => $missing,
        ];
    }

    /**
     * Option-bearing answers arrive as arrays that may hold nulls for unanswered groups.
     */
    private function isBlankAnswer(mixed $answer): bool
    {
        if (is_array($answer)) {
            return array_filter($answer, fn ($item) => $item !== null && $item !== '') === [];
        }

        return blank($answer);
    }
}
