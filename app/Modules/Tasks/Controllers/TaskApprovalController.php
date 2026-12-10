<?php

declare(strict_types=1);

namespace App\Modules\Tasks\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Tasks\Actions\DecideTaskApproval;
use App\Modules\Tasks\Actions\RequestTaskApproval;
use App\Modules\Tasks\Models\Task;
use App\Modules\Tasks\Requests\DecideTaskApprovalRequest;
use App\Modules\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Ügyfél jóváhagyás: kérés és visszavonás (munkatárs), döntés (ügyfél).
 */
final class TaskApprovalController extends Controller
{
    public function store(Request $request, Task $task, RequestTaskApproval $approval): RedirectResponse
    {
        $this->authorize('requestApproval', $task);

        /** @var User $user */
        $user = $request->user();
        $approval->request($user, $task);

        $this->toast(__('tasks.approval.requested'));

        return back();
    }

    public function destroy(Request $request, Task $task, RequestTaskApproval $approval): RedirectResponse
    {
        $this->authorize('requestApproval', $task);

        /** @var User $user */
        $user = $request->user();
        $approval->cancel($user, $task);

        $this->toast(__('tasks.approval.cancelled'));

        return back();
    }

    public function decide(DecideTaskApprovalRequest $request, Task $task, DecideTaskApproval $decide): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $approved = $request->approved();

        $decide->handle($user, $task, $approved, $request->string('reason')->toString());

        $this->toast(__($approved ? 'tasks.approval.approved' : 'tasks.approval.changes_sent'));

        return back();
    }
}
