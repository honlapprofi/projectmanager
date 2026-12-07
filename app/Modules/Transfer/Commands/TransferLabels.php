<?php

declare(strict_types=1);

namespace App\Modules\Transfer\Commands;

/**
 * A táblák magyar megnevezése az export és import összesítőjéhez.
 */
final class TransferLabels
{
    public const array LABELS = [
        'users' => 'Felhasználó',
        'workspaces' => 'Munkatér',
        'projects' => 'Projekt',
        'project_user' => 'Projekttagság',
        'tasks' => 'Feladat',
        'task_user' => 'Feladat felelőse',
        'task_comments' => 'Komment',
        'task_attachments' => 'Csatolmány',
        'time_entries' => 'Időbejegyzés',
        'task_templates' => 'Sablon',
    ];
}
