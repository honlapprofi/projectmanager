<?php

declare(strict_types=1);

namespace App\Modules\BugReports\Requests;

use App\Modules\Attachments\Requests\AttachmentRequest;
use App\Modules\Projects\Models\Project;
use App\Modules\Tasks\Enums\TaskPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

final class BugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $project = $this->project();

        // Hianyzo projektnel a validacio szol, idegen projektnel nincs hozzaferes.
        return $user !== null && $user->isClient()
            && ($project === null || $user->can('reportBug', $project));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => trim($this->string('title')->toString()),
            'page_url' => trim($this->string('page_url')->toString()) ?: null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', Rule::exists('projects', 'id')->whereNull('deleted_at')],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:10000'],
            'page_url' => ['nullable', 'string', 'max:2000', 'url:http,https'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'files' => ['array', 'max:'.config()->integer('projectmanager.attachments.max_files')],
            'files.*' => AttachmentRequest::fileRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'project_id' => __('bug_reports.attributes.project'),
            'title' => __('bug_reports.attributes.title'),
            'description' => __('bug_reports.attributes.description'),
            'page_url' => __('bug_reports.attributes.page_url'),
            'priority' => __('bug_reports.attributes.priority'),
            'files' => __('attachments.attributes.files'),
            'files.*' => __('attachments.attributes.file'),
        ];
    }

    public function project(): ?Project
    {
        return Project::query()->find($this->integer('project_id'));
    }

    /**
     * @return list<UploadedFile>
     */
    public function uploadedFiles(): array
    {
        return array_values(array_filter(
            (array) $this->file('files', []),
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
    }
}
