<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Tasks\Models\TaskStatus;
use App\Modules\Templates\Models\ProjectTemplate;
use Illuminate\Database\Seeder;

/**
 * Két induló projekt sablon. Idempotens: a már meglévő (azonos nevű)
 * sablont nem írja felül, így élesen is bármikor futtatható.
 */
final class ProjectTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $statuses = TaskStatus::query()->ordered()->get();

        if ($statuses->isEmpty()) {
            return;
        }

        $todo = TaskStatus::defaultStatus();
        $doing = $statuses->first(static fn (TaskStatus $s): bool => ! $s->is_completed && $s->id !== $todo->id);
        $done = $statuses->first(static fn (TaskStatus $s): bool => $s->is_completed);

        foreach ($this->templates() as $definition) {
            if (ProjectTemplate::query()->where('name', $definition['name'])->exists()) {
                continue;
            }

            $template = ProjectTemplate::query()->create([
                'name' => $definition['name'],
                'description' => $definition['description'],
                'color' => $definition['color'],
                'status_names' => $this->columnNames($definition['columns'], $todo, $doing, $done),
            ]);

            foreach ($definition['tasks'] as $position => $task) {
                $template->tasks()->create([
                    'title' => $task['title'],
                    'priority' => $task['priority'] ?? 'normal',
                    'recurrence' => $task['recurrence'] ?? null,
                    'due_offset_days' => $task['due'],
                    'subtasks' => $task['subtasks'] ?? [],
                    'position' => $position + 1,
                ]);
            }
        }
    }

    /**
     * Oszlopnevek az alap, a folyamatban és a kész státuszhoz (ha létezik).
     *
     * @param  array{0: string, 1: string, 2: string}  $names
     * @return array<int, string>
     */
    private function columnNames(array $names, TaskStatus $todo, ?TaskStatus $doing, ?TaskStatus $done): array
    {
        $columns = [$todo->id => $names[0]];

        if ($doing !== null) {
            $columns[$doing->id] = $names[1];
        }

        if ($done !== null) {
            $columns[$done->id] = $names[2];
        }

        return $columns;
    }

    /**
     * @return list<array{name: string, description: string, color: string, columns: array{0: string, 1: string, 2: string}, tasks: list<array{title: string, due: int, priority?: string, recurrence?: string, subtasks?: list<string>}>}>
     */
    private function templates(): array
    {
        return [
            [
                'name' => 'Új WordPress oldal',
                'description' => 'Új WordPress weboldal elkészítése az igényfelméréstől az átadásig.',
                'color' => '#0ea5e9',
                'columns' => ['Teendő', 'Fejlesztés alatt', 'Átadva'],
                'tasks' => [
                    ['title' => 'Projektindító egyeztetés', 'due' => 2, 'priority' => 'high', 'subtasks' => ['Igényfelmérés', 'Oldaltérkép jóváhagyása', 'Anyagok bekérése (szövegek, képek, logó)']],
                    ['title' => 'Domain és tárhely', 'due' => 3, 'subtasks' => ['Domain regisztráció vagy átirányítás', 'Tárhely és SSL tanúsítvány', 'Teszt aldomain létrehozása']],
                    ['title' => 'WordPress telepítés és alapbeállítások', 'due' => 5, 'subtasks' => ['WordPress telepítése', 'Téma és oldalépítő telepítése', 'Alap bővítmények (biztonság, gyorsítótár, mentés)', 'Általános és permalink beállítások']],
                    ['title' => 'Arculat és design', 'due' => 10, 'subtasks' => ['Színek és betűtípusok', 'Főoldal terve', 'Aloldal sablonok']],
                    ['title' => 'Oldalak felépítése', 'due' => 20, 'subtasks' => ['Főoldal', 'Rólunk', 'Szolgáltatások', 'Kapcsolat', 'Adatkezelési tájékoztató és ÁSZF']],
                    ['title' => 'Űrlapok és integrációk', 'due' => 22, 'subtasks' => ['Kapcsolati űrlap', 'E-mail küldés (SMTP) teszt', 'Analitika és Tag Manager', 'Süti hozzájáruló sáv']],
                    ['title' => 'SEO alapok', 'due' => 24, 'subtasks' => ['Címek és meta leírások', 'Oldaltérkép és robots.txt', 'Search Console beállítása']],
                    ['title' => 'Tesztelés', 'due' => 26, 'priority' => 'high', 'subtasks' => ['Mobil és tablet nézet', 'Böngészők', 'Sebességmérés', 'Linkek és űrlapok ellenőrzése']],
                    ['title' => 'Ügyfél jóváhagyás és élesítés', 'due' => 28, 'priority' => 'high', 'subtasks' => ['Ügyfél jóváhagyása', 'Élesítés', 'Átirányítások', 'Automatikus mentés beállítása']],
                    ['title' => 'Átadás és oktatás', 'due' => 30, 'subtasks' => ['Belépési adatok átadása', 'Szerkesztés oktatása']],
                ],
            ],
            [
                'name' => 'Havi karbantartás',
                'description' => 'Havonta ismétlődő weboldal karbantartás. Egy feladat lezárásakor automatikusan létrejön a következő havi.',
                'color' => '#22c55e',
                'columns' => ['Esedékes', 'Folyamatban', 'Elvégezve'],
                'tasks' => [
                    ['title' => 'Biztonsági mentés ellenőrzése', 'due' => 1, 'recurrence' => 'monthly'],
                    ['title' => 'WordPress, téma és bővítmény frissítések', 'due' => 3, 'recurrence' => 'monthly', 'subtasks' => ['Mentés a frissítés előtt', 'Frissítések telepítése', 'Az oldal ellenőrzése frissítés után']],
                    ['title' => 'Biztonsági ellenőrzés', 'due' => 5, 'recurrence' => 'monthly', 'subtasks' => ['Kártevő keresés', 'Admin felhasználók átnézése']],
                    ['title' => 'Sebesség és működés ellenőrzése', 'due' => 7, 'recurrence' => 'monthly', 'subtasks' => ['PageSpeed mérés', 'Űrlapok tesztje', 'Hibás linkek keresése']],
                    ['title' => 'Havi riport az ügyfélnek', 'due' => 10, 'recurrence' => 'monthly'],
                ],
            ],
        ];
    }
}
