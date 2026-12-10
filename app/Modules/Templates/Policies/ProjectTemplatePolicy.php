<?php

declare(strict_types=1);

namespace App\Modules\Templates\Policies;

use App\Modules\Templates\Models\ProjectTemplate;
use App\Modules\Users\Models\User;

/**
 * Projekt sablont munkatárs és admin lát, használ és hoz létre; módosítani,
 * törölni a létrehozó vagy admin tud. Ügyfél semmit.
 */
final class ProjectTemplatePolicy
{
    public function viewAny(User $actor): bool
    {
        return ! $actor->isClient();
    }

    public function view(User $actor, ProjectTemplate $template): bool
    {
        return ! $actor->isClient();
    }

    public function create(User $actor): bool
    {
        return ! $actor->isClient();
    }

    public function update(User $actor, ProjectTemplate $template): bool
    {
        return $actor->isAdmin() || ($actor->isStaff() && $template->created_by === $actor->id);
    }

    public function delete(User $actor, ProjectTemplate $template): bool
    {
        return $this->update($actor, $template);
    }
}
