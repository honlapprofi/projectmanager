<?php

declare(strict_types=1);

namespace App\Modules\Comments\Requests;

use App\Modules\Comments\Models\TaskComment;
use App\Modules\Tasks\Models\Task;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task instanceof Task && ($this->user()?->can('create', [TaskComment::class, $task]) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'body' => trim($this->string('body')->toString()),
            'mention_ids' => Cast::idList($this->input('mention_ids', [])),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:10000'],
            'is_internal' => ['boolean'],
            'mention_ids' => ['array', 'max:20'],
            'mention_ids.*' => ['integer', 'distinct', Rule::in($this->mentionableIds())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'body' => __('comments.attributes.body'),
            'mention_ids.*' => __('comments.attributes.mention'),
        ];
    }

    public function isInternal(): bool
    {
        $user = $this->user();

        // Ügyfél csak ügyfélnek is látható hozzászólást írhat.
        return $user instanceof User && ! $user->isClient() && $this->boolean('is_internal');
    }

    /**
     * Akik említhetők: a projekt tagjai; belső hozzászólásnál ügyfél nem.
     *
     * @return list<int>
     */
    private function mentionableIds(): array
    {
        $task = $this->route('task');

        if (! $task instanceof Task) {
            return [];
        }

        $internal = $this->isInternal();
        $ids = [];

        foreach ($task->project->members as $member) {
            if (! ($internal && $member->isClient())) {
                $ids[] = $member->id;
            }
        }

        return $ids;
    }
}
