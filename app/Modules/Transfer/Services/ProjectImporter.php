<?php

declare(strict_types=1);

namespace App\Modules\Transfer\Services;

use App\Modules\Activity\Services\ActivityLogger;
use App\Modules\Attachments\Actions\StoreAttachments;
use App\Modules\Users\Enums\RoleSlug;
use App\Modules\Users\Models\Role;
use App\Modules\Users\Models\User;
use App\Support\Cast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * A ProjectExporter csomagjának betöltése. Csak új sorokat hoz létre, új
 * azonosítókkal, a meglévő adatokhoz nem nyúl. Próbafuttatásban mindent
 * végigcsinál egy tranzakcióban, majd visszagörgeti, és fájlt sem ír.
 *
 * Felhasználók: e-mail-cím szerint párosít (a --map átirányítással). Akit
 * nem talál, azt a tartalék felhasználóhoz köti, vagy kérésre létrehozza
 * véletlen jelszóval (ő később jelszót állít).
 */
final class ProjectImporter
{
    /**
     * Azok az oszlopok, amelyek felhasználó-azonosítót tartalmaznak.
     */
    public const array USER_COLUMNS = ['owner_id', 'created_by', 'updated_by', 'user_id', 'added_by', 'assigned_by'];

    /**
     * Táblánként csak ezek az oszlopok tölthetők be a csomagból; minden más
     * kulcsot (pl. egy kézzel szerkesztett csomagban) figyelmen kívül hagyunk.
     */
    private const array COLUMNS = [
        'workspaces' => ['name', 'description', 'color', 'created_by', 'updated_by', 'created_at', 'updated_at'],
        'projects' => ['workspace_id', 'name', 'description', 'color', 'status_names', 'hidden_status_ids', 'start_date', 'due_date', 'archived_at', 'owner_id', 'created_by', 'updated_by', 'created_at', 'updated_at'],
        'project_user' => ['project_id', 'user_id', 'added_by', 'created_at', 'updated_at'],
        'tasks' => ['project_id', 'parent_id', 'status_id', 'title', 'description', 'priority', 'recurrence', 'recurred_task_id', 'start_date', 'due_date', 'position', 'completed_at', 'owner_id', 'created_by', 'updated_by', 'created_at', 'updated_at'],
        'task_user' => ['task_id', 'user_id', 'assigned_by', 'created_at', 'updated_at'],
        'task_comments' => ['task_id', 'user_id', 'body', 'is_internal', 'mentions', 'created_at', 'updated_at'],
        'task_attachments' => ['task_id', 'comment_id', 'user_id', 'disk', 'path', 'original_name', 'mime_type', 'size', 'checksum', 'is_internal', 'created_at', 'updated_at'],
        'time_entries' => ['task_id', 'user_id', 'started_at', 'ended_at', 'duration_seconds', 'note', 'created_at', 'updated_at'],
        'task_templates' => ['name', 'title', 'description', 'priority', 'due_in_days', 'subtasks', 'created_by', 'updated_by', 'created_at', 'updated_at'],
    ];

    /** @var array<int, int> */
    private array $users = [];

    /** @var array<int, int> */
    private array $statuses = [];

    /** @var array<string, array<int, int>> */
    private array $ids = [];

    /** @var array<string, list<string>> */
    private array $columns = [];

    /** @var list<string> */
    private array $writtenFiles = [];

    private ImportReport $report;

    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * @param  array<string, string>  $userMap  forrás e-mail => cél e-mail
     */
    public function import(string $path, bool $dryRun, array $userMap = [], ?string $fallbackEmail = null, bool $createUsers = false): ImportReport
    {
        $this->users = $this->statuses = $this->ids = $this->columns = $this->writtenFiles = [];
        $this->report = new ImportReport($dryRun);

        $zip = $this->open($path);
        $manifest = $this->manifest($zip);

        DB::beginTransaction();

        try {
            $this->mapUsers($this->list($manifest['users'] ?? []), $userMap, $fallbackEmail, $createUsers, $dryRun);
            $this->mapStatuses($this->list($manifest['statuses'] ?? []));

            /** @var array<string, mixed> $tables */
            $tables = is_array($manifest['tables'] ?? null) ? $manifest['tables'] : [];
            $this->importTables($tables, $zip, $dryRun);

            if ($dryRun) {
                DB::rollBack();
            } else {
                DB::commit();
                $this->activity->log('projects.imported', properties: ['counts' => $this->report->counts]);
            }
        } catch (Throwable $e) {
            DB::rollBack();
            $this->removeWrittenFiles();

            throw $e;
        } finally {
            $zip->close();
        }

        return $this->report;
    }

    /**
     * @param  array<string, mixed>  $tables
     */
    private function importTables(array $tables, ZipArchive $zip, bool $dryRun): void
    {
        foreach ($this->list($tables['workspaces'] ?? []) as $row) {
            $existing = DB::table('workspaces')->whereNull('deleted_at')->where('name', $row['name'] ?? '')->value('id');

            if ($existing !== null) {
                $this->ids['workspaces'][Cast::int($row['id'] ?? null)] = Cast::int($existing);
                $this->report->warn('A(z) „'.Cast::string($row['name'] ?? null).'” munkatér már létezik, abba kerülnek a projektek.');

                continue;
            }

            $this->insert('workspaces', $row);
        }

        foreach ($this->list($tables['projects'] ?? []) as $row) {
            if (DB::table('projects')->whereNull('deleted_at')->where('name', $row['name'] ?? '')->exists()) {
                $this->report->warn('Már van „'.Cast::string($row['name'] ?? null).'” nevű projekt, egy második példány jön létre.');
            }

            $row['workspace_id'] = $this->ref('workspaces', $row['workspace_id'] ?? null);
            $row['status_names'] = $this->remapStatusNames($row['status_names'] ?? null);
            $row['hidden_status_ids'] = $this->remapHiddenStatuses($row['hidden_status_ids'] ?? null);
            $this->insert('projects', $row);
        }

        $this->insertPivot('project_user', $this->list($tables['project_user'] ?? []), 'project_id', 'projects');

        $tasks = $this->list($tables['tasks'] ?? []);

        foreach ($tasks as $row) {
            $row['project_id'] = $this->ref('projects', $row['project_id'] ?? null);
            $row['status_id'] = $this->statuses[Cast::int($row['status_id'] ?? null)] ?? $this->defaultStatus();
            $row['parent_id'] = null;
            $row['recurred_task_id'] = null;
            $this->insert('tasks', $row);
        }

        // Második kör: a feladatok egymásra mutató hivatkozásai.
        foreach ($tasks as $row) {
            $updates = array_filter([
                'parent_id' => $this->refOrNull('tasks', $row['parent_id'] ?? null),
                'recurred_task_id' => $this->refOrNull('tasks', $row['recurred_task_id'] ?? null),
            ], static fn (?int $id): bool => $id !== null);

            if ($updates !== []) {
                DB::table('tasks')->where('id', $this->ref('tasks', $row['id'] ?? null))->update($updates);
            }
        }

        $this->insertPivot('task_user', $this->list($tables['task_user'] ?? []), 'task_id', 'tasks');

        foreach ($this->list($tables['task_comments'] ?? []) as $row) {
            $row['task_id'] = $this->ref('tasks', $row['task_id'] ?? null);

            if (isset($row['mentions'])) {
                $mentions = array_map(fn (int $id): ?int => $this->users[$id] ?? null, Cast::idList(json_decode(Cast::string($row['mentions']), true)));
                $row['mentions'] = json_encode(array_values(array_unique(array_filter($mentions))), JSON_THROW_ON_ERROR);
            }

            $this->insert('task_comments', $row);
        }

        $this->importAttachments($this->list($tables['task_attachments'] ?? []), $zip, $dryRun);

        foreach ($this->list($tables['time_entries'] ?? []) as $row) {
            $row['task_id'] = $this->ref('tasks', $row['task_id'] ?? null);
            $this->insert('time_entries', $row);
        }

        foreach ($this->list($tables['task_templates'] ?? []) as $row) {
            if (DB::table('task_templates')->where('name', $row['name'] ?? '')->exists()) {
                $this->report->warn('A(z) „'.Cast::string($row['name'] ?? null).'” sablon már létezik, kimarad.');

                continue;
            }

            $this->insert('task_templates', $row);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function importAttachments(array $rows, ZipArchive $zip, bool $dryRun): void
    {
        $diskName = config()->string('projectmanager.attachments.disk');
        $directory = config()->string('projectmanager.attachments.directory');
        $disk = Storage::disk($diskName);

        foreach ($rows as $row) {
            $contents = $zip->getFromName('files/'.Cast::int($row['id'] ?? null));

            if ($contents === false) {
                $this->report->warn('Hiányzó csatolmányfájl kimarad: '.Cast::string($row['original_name'] ?? null));

                continue;
            }

            // A név és a kiterjesztés a csomagból jön, ezért ugyanúgy tisztítjuk,
            // mint egy webes feltöltésnél: a lemezre csak engedélyezett
            // kiterjesztés kerülhet.
            $row['original_name'] = StoreAttachments::cleanName(Cast::string($row['original_name'] ?? null));
            $extension = Str::lower(pathinfo($row['original_name'], PATHINFO_EXTENSION));
            $extension = in_array($extension, config()->array('projectmanager.attachments.extensions'), true) ? $extension : '';
            $path = trim($directory.'/'.Str::uuid()->toString().($extension !== '' ? '.'.$extension : ''), '/');

            if (! $dryRun) {
                if (! $disk->put($path, $contents)) {
                    throw new RuntimeException('A csatolmány nem írható: '.$path);
                }

                $this->writtenFiles[] = $path;
            }

            $row['task_id'] = $this->ref('tasks', $row['task_id'] ?? null);
            $row['comment_id'] = $this->refOrNull('task_comments', $row['comment_id'] ?? null);
            $row['disk'] = $diskName;
            $row['path'] = $path;
            $this->insert('task_attachments', $row);
        }
    }

    /**
     * Kapcsolótábla (tagság, felelős): a duplikált párokat kihagyja, mert
     * több forrás-felhasználó is ugyanarra a célfiókra mutathat.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertPivot(string $table, array $rows, string $parentColumn, string $parentTable): void
    {
        $seen = [];

        foreach ($rows as $row) {
            $row[$parentColumn] = $this->ref($parentTable, $row[$parentColumn] ?? null);
            $userId = $this->users[Cast::int($row['user_id'] ?? null)] ?? null;
            $key = Cast::int($row[$parentColumn]).'|'.$userId;

            if ($userId === null || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $this->insert($table, $row);
        }
    }

    /**
     * Egy sor beszúrása új azonosítóval, a felhasználói hivatkozások
     * átírásával, csak a céltáblában létező oszlopokkal.
     *
     * @param  array<string, mixed>  $row
     */
    private function insert(string $table, array $row): int
    {
        $sourceId = Cast::int($row['id'] ?? null);
        unset($row['id']);

        foreach (self::USER_COLUMNS as $column) {
            if (array_key_exists($column, $row)) {
                $row[$column] = $row[$column] === null ? null : ($this->users[Cast::int($row[$column])] ?? null);
            }
        }

        // Engedélyezett oszlopok, és ezek közül is csak a céltáblában létezők.
        $this->columns[$table] ??= array_values(array_intersect(self::COLUMNS[$table] ?? [], Schema::getColumnListing($table)));
        $values = array_intersect_key($row, array_flip($this->columns[$table]));

        $id = DB::table($table)->insertGetId($values);
        $this->ids[$table][$sourceId] = $id;
        $this->report->count($table);

        return $id;
    }

    private function ref(string $table, mixed $sourceId): int
    {
        return $this->refOrNull($table, $sourceId)
            ?? throw new RuntimeException('Sérült csomag: hiányzó hivatkozás ('.$table.' #'.Cast::string($sourceId).').');
    }

    private function refOrNull(string $table, mixed $sourceId): ?int
    {
        return $sourceId === null ? null : ($this->ids[$table][Cast::int($sourceId)] ?? null);
    }

    /**
     * @param  list<array<string, mixed>>  $sourceUsers
     * @param  array<string, string>  $userMap
     */
    private function mapUsers(array $sourceUsers, array $userMap, ?string $fallbackEmail, bool $createUsers, bool $dryRun): void
    {
        $map = [];

        foreach ($userMap as $from => $to) {
            $map[Str::lower(trim($from))] = Str::lower(trim($to));
        }

        $fallback = $fallbackEmail !== null
            ? User::query()->where('email', Str::lower(trim($fallbackEmail)))->first()
            : (User::query()->where('is_owner', true)->first() ?? User::query()->active()->orderBy('id')->first());

        if ($fallback === null) {
            throw new RuntimeException($fallbackEmail !== null
                ? 'Nincs ilyen tartalék felhasználó: '.$fallbackEmail
                : 'Ebben a telepítésben még nincs felhasználó. Előbb futtasd: php artisan app:create-admin');
        }

        foreach ($sourceUsers as $source) {
            $sourceEmail = Str::lower(Cast::string($source['email'] ?? null));
            $targetEmail = $map[$sourceEmail] ?? $sourceEmail;
            $target = User::query()->where('email', $targetEmail)->first();

            if ($target === null && $createUsers) {
                $target = $this->createUser($source, $targetEmail);
                $this->report->user($sourceEmail, $targetEmail.' (új fiók, jelszót kell állítani)');
            } elseif ($target === null) {
                $target = $fallback;
                $this->report->user($sourceEmail, $fallback->email.' (nincs ilyen fiók, a tartalék fiókhoz kerül)');
            } else {
                $this->report->user($sourceEmail, $target->email);
            }

            $this->users[Cast::int($source['id'] ?? null)] = $target->id;
        }
    }

    /**
     * @param  array<string, mixed>  $source
     */
    private function createUser(array $source, string $email): User
    {
        // A csomagban szereplő szerepkörnek nem hiszünk: admin jogot import
        // soha nem ad. Ügyfél ügyfél marad, mindenki más munkatárs lesz;
        // magasabb jogot csak egy admin adhat az Admin felületen.
        $role = RoleSlug::tryFrom(Cast::string($source['role'] ?? null)) === RoleSlug::Client
            ? RoleSlug::Client
            : RoleSlug::Staff;

        $user = new User([
            'name' => Cast::string($source['name'] ?? null, $email),
            'email' => $email,
            'password' => Str::password(48),
            'role_id' => Role::idFor($role),
            'is_active' => true,
        ]);
        $user->save();

        return $user;
    }

    /**
     * Státuszok név szerint (kis- és nagybetű nélkül). Ha nincs ilyen név,
     * a kész státusz a cél első kész státuszára, a többi az alapértelmezettre kerül.
     *
     * @param  list<array<string, mixed>>  $sourceStatuses
     */
    private function mapStatuses(array $sourceStatuses): void
    {
        $targets = DB::table('task_statuses')->orderBy('position')->orderBy('id')->get(['id', 'name', 'is_completed']);

        if ($targets->isEmpty()) {
            throw new RuntimeException('Ebben a telepítésben még nincsenek feladatstátuszok. Előbb futtasd: php artisan app:create-admin');
        }

        foreach ($sourceStatuses as $source) {
            $name = Str::lower(Cast::string($source['name'] ?? null));
            $match = $targets->first(static fn (object $t): bool => Str::lower(Cast::string($t->name ?? null)) === $name);

            if ($match === null) {
                $completed = (bool) ($source['is_completed'] ?? false);
                $match = $completed ? $targets->first(static fn (object $t): bool => (bool) ($t->is_completed ?? false)) : null;
                $targetId = $match !== null ? Cast::int($match->id ?? null) : $this->defaultStatus();
                $this->report->warn('A(z) „'.Cast::string($source['name'] ?? null).'” státusz itt nem létezik, helyette: '.Cast::string(DB::table('task_statuses')->where('id', $targetId)->value('name')));
                $this->statuses[Cast::int($source['id'] ?? null)] = $targetId;

                continue;
            }

            $this->statuses[Cast::int($source['id'] ?? null)] = Cast::int($match->id ?? null);
        }
    }

    private function defaultStatus(): int
    {
        return Cast::int(DB::table('task_statuses')->where('is_default', true)->value('id')
            ?? DB::table('task_statuses')->orderBy('position')->orderBy('id')->value('id'));
    }

    private function remapStatusNames(mixed $value): ?string
    {
        $names = json_decode(Cast::string($value), true);

        if (! is_array($names)) {
            return null;
        }

        $mapped = [];

        foreach ($names as $statusId => $name) {
            $target = $this->statuses[Cast::int($statusId)] ?? null;

            if ($target !== null && is_string($name) && $name !== '') {
                $mapped[$target] = $name;
            }
        }

        return $mapped === [] ? null : json_encode((object) $mapped, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * A régi rendszerben elrejtett oszlopok az ide leképezett státuszokra.
     */
    private function remapHiddenStatuses(mixed $value): ?string
    {
        $ids = $value === null ? null : json_decode(Cast::string($value), true);

        if (! is_array($ids)) {
            return null;
        }

        $mapped = [];

        foreach ($ids as $statusId) {
            $target = $this->statuses[Cast::int($statusId)] ?? null;

            if ($target !== null) {
                $mapped[] = $target;
            }
        }

        $mapped = array_values(array_unique($mapped));

        return $mapped === [] ? null : json_encode($mapped, JSON_THROW_ON_ERROR);
    }

    private function open(string $path): ZipArchive
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('A PHP zip bővítménye nincs bekapcsolva.');
        }

        $zip = new ZipArchive;

        if (! is_file($path) || $zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('A csomag nem nyitható meg: '.$path);
        }

        return $zip;
    }

    /**
     * @return array<string, mixed>
     */
    private function manifest(ZipArchive $zip): array
    {
        $json = $zip->getFromName('manifest.json');
        $manifest = $json === false ? null : json_decode($json, true);

        if (! is_array($manifest) || ($manifest['format'] ?? null) !== ProjectExporter::FORMAT) {
            $zip->close();

            throw new RuntimeException('Ez nem a Projektkezelő export csomagja.');
        }

        if (Cast::int($manifest['version'] ?? null) > ProjectExporter::VERSION) {
            $zip->close();

            throw new RuntimeException('A csomag újabb verzióból készült. Előbb frissítsd ezt a telepítést.');
        }

        /** @var array<string, mixed> $manifest */
        return $manifest;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function list(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $rows = [];

        foreach ($value as $row) {
            if (is_array($row)) {
                /** @var array<string, mixed> $row */
                $rows[] = $row;
            }
        }

        return $rows;
    }

    private function removeWrittenFiles(): void
    {
        $disk = Storage::disk(config()->string('projectmanager.attachments.disk'));

        foreach ($this->writtenFiles as $path) {
            $disk->delete($path);
        }
    }
}
