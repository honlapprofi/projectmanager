<?php

declare(strict_types=1);

namespace App\Modules\Transfer\Services;

use App\Support\Cast;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

/**
 * Projektek kimentése egy zip csomagba, hogy egy másik telepítésbe (pl. a
 * helyi gépről az éles szerverre) át lehessen vinni őket. A csomagban egy
 * manifest.json van az adatokkal, és a csatolmányok fájljai.
 *
 * Nem kerül bele: jelszó, 2FA titok, eseménynapló, értesítések, törölt elemek,
 * futó időzítők.
 */
final readonly class ProjectExporter
{
    public const string FORMAT = 'projectmanager-export';

    public const int VERSION = 1;

    /**
     * @param  list<int>  $projectIds  üres lista esetén minden (nem törölt) projekt
     * @return array<string, int> táblánkénti darabszám
     */
    public function export(string $path, array $projectIds = []): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('A PHP zip bővítménye nincs bekapcsolva.');
        }

        $projects = $this->rows(DB::table('projects')
            ->whereNull('deleted_at')
            ->when($projectIds !== [], static fn (Builder $q) => $q->whereIn('id', $projectIds))
            ->orderBy('id'));
        $projectIdList = $this->ids($projects);

        $workspaces = $this->rows(DB::table('workspaces')->whereIn('id', $this->ids($projects, 'workspace_id'))->orderBy('id'));
        $tasks = $this->liveTasks($this->rows(DB::table('tasks')
            ->whereIn('project_id', $projectIdList)
            ->whereNull('deleted_at')
            ->orderBy('id')));
        $taskIds = $this->ids($tasks);

        $comments = $this->rows(DB::table('task_comments')->whereIn('task_id', $taskIds)->whereNull('deleted_at')->orderBy('id'));
        $commentIds = $this->ids($comments);
        $attachments = array_map(
            static function (array $row) use ($commentIds): array {
                if (! in_array(Cast::int($row['comment_id'] ?? null), $commentIds, true)) {
                    $row['comment_id'] = null;
                }

                return $row;
            },
            $this->rows(DB::table('task_attachments')->whereIn('task_id', $taskIds)->whereNull('deleted_at')->orderBy('id')),
        );

        $tables = [
            'workspaces' => $workspaces,
            'projects' => $projects,
            'project_user' => $this->rows(DB::table('project_user')->whereIn('project_id', $projectIdList)->orderBy('id')),
            'tasks' => $tasks,
            'task_user' => $this->rows(DB::table('task_user')->whereIn('task_id', $taskIds)->orderBy('id')),
            'task_comments' => $comments,
            'task_attachments' => $attachments,
            // Futó időzítőt nem viszünk át, csak lezárt bejegyzéseket.
            'time_entries' => $this->rows(DB::table('time_entries')->whereIn('task_id', $taskIds)->whereNotNull('ended_at')->orderBy('id')),
            'task_templates' => $this->rows(DB::table('task_templates')->orderBy('id')),
        ];

        $users = $this->users($tables);

        $manifest = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'exported_at' => now()->toIso8601String(),
            'users' => $users,
            'statuses' => $this->rows(DB::table('task_statuses')->orderBy('position')->orderBy('id')),
            'tables' => $tables,
        ];

        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            throw new RuntimeException('A célmappa nem hozható létre: '.$directory);
        }

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('A csomag nem hozható létre: '.$path);
        }

        $zip->addFromString('manifest.json', json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

        $missing = 0;

        foreach ($attachments as $row) {
            $disk = Storage::disk(Cast::string($row['disk'] ?? null, 'private'));
            $file = Cast::string($row['path'] ?? null);

            if ($file === '' || ! $disk->exists($file)) {
                $missing++;

                continue;
            }

            $zip->addFromString('files/'.Cast::int($row['id'] ?? null), (string) $disk->get($file));
        }

        $zip->close();

        // A csomagban nevek, e-mail-címek, kommentek és fájlok vannak: csak a
        // tulajdonos olvashatja.
        @chmod($path, 0600);

        $counts = array_map(count(...), $tables);
        $counts['users'] = count($users);
        $counts['missing_files'] = $missing;

        return $counts;
    }

    /**
     * Csak azok a feladatok, amelyek szülője is átkerül (törölt szülő
     * részfeladatai nélkül).
     *
     * @param  list<array<string, mixed>>  $tasks
     * @return list<array<string, mixed>>
     */
    private function liveTasks(array $tasks): array
    {
        do {
            $ids = $this->ids($tasks);
            $before = count($tasks);
            $tasks = array_values(array_filter(
                $tasks,
                static fn (array $task): bool => ($task['parent_id'] ?? null) === null
                    || in_array(Cast::int($task['parent_id']), $ids, true),
            ));
        } while (count($tasks) !== $before);

        return $tasks;
    }

    /**
     * A csomagban hivatkozott felhasználók: csak e-mail, név és szerepkör.
     *
     * @param  array<string, list<array<string, mixed>>>  $tables
     * @return list<array<string, mixed>>
     */
    private function users(array $tables): array
    {
        $ids = [];

        foreach ($tables as $rows) {
            foreach ($rows as $row) {
                foreach (ProjectImporter::USER_COLUMNS as $column) {
                    if (isset($row[$column])) {
                        $ids[] = Cast::int($row[$column]);
                    }
                }

                if (isset($row['mentions'])) {
                    $ids = [...$ids, ...Cast::idList(json_decode(Cast::string($row['mentions']), true))];
                }
            }
        }

        return $this->rows(DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->whereIn('users.id', array_values(array_unique($ids)))
            ->orderBy('users.id')
            ->select(['users.id', 'users.name', 'users.email', 'roles.slug as role']));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        $rows = [];

        foreach ($query->get() as $row) {
            $item = [];

            foreach (get_object_vars($row) as $column => $value) {
                $item[(string) $column] = $value;
            }

            $rows[] = $item;
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<int>
     */
    private function ids(array $rows, string $column = 'id'): array
    {
        return Cast::idList(array_column($rows, $column));
    }
}
