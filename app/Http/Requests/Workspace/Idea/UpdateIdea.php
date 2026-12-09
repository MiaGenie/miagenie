<?php

namespace App\Http\Requests\Workspace\Idea;

use App\Enums\IdeaSource;
use App\Enums\IdeaStatus;
use App\Models\Idea;
use App\Support\PublishTargets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule as ValidationRule;
use Inovector\Mixpost\Facades\WorkspaceManager;

/**
 * The edit form of an idea. The post format, funnel stage and content pillar are fixed once the
 * idea exists: they are neither validated nor written, and the stored format decides which
 * providers the idea can be published to.
 */
class UpdateIdea extends FormRequest
{
    protected ?Idea $editedIdea = null;

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'goal' => ['nullable', 'string', 'max:5000'],
            'suggested_content' => ['nullable', 'string', 'max:5000'],
            'multimedia_suggestion' => ['nullable', 'string', 'max:5000'],
            'production_instructions' => ['nullable', 'string', 'max:5000'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['required', 'string', 'max:5000'],
            'publish_to' => ['nullable', 'array'],
            'publish_to.*' => ['required', 'string', ValidationRule::in($this->availableTargets())],
            'status' => [ValidationRule::enum(IdeaStatus::class)],
            'source' => [ValidationRule::enum(IdeaSource::class)],
        ];
    }

    public function handle(): int
    {
        return $this->idea()->update([
            'title' => $this->input('title'),
            'goal' => $this->input('goal'),
            'suggested_content' => $this->input('suggested_content'),
            'multimedia_suggestion' => $this->input('multimedia_suggestion'),
            'production_instructions' => $this->input('production_instructions'),
            'images' => $this->images(),
            'publish_to' => $this->publishTo(),
            'status' => $this->input('status'),
            'source' => $this->input('source'),
        ]);
    }

    /**
     * The idea being edited, looked up once for both validation and the update.
     */
    protected function idea(): Idea
    {
        return $this->editedIdea ??= Idea::firstOrFailByUuid($this->route('idea'));
    }

    /**
     * The image briefs as a list, or null when there are none: an empty list is nothing to keep.
     *
     * @return list<string>|null
     */
    protected function images(): ?array
    {
        $images = array_values((array) $this->input('images', []));

        return $images === [] ? null : $images;
    }

    /**
     * The providers to publish to as a list, or null when there are none.
     *
     * @return list<string>|null
     */
    protected function publishTo(): ?array
    {
        $providers = array_values(array_unique((array) $this->input('publish_to', [])));

        return $providers === [] ? null : $providers;
    }

    /**
     * The providers on offer for the idea's stored format: those with an account that accept it.
     *
     * @return list<string>
     */
    protected function availableTargets(): array
    {
        return PublishTargets::forWorkspace(WorkspaceManager::current()->id)->available($this->idea()->post_format);
    }
}
