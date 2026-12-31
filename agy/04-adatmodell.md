# Adatmodell

Migrációk: `database/migrations`. A modellek a saját moduljukban vannak.

## Fő kapcsolatok

```text
workspaces 1-n projects 1-n tasks 1-n task_comments, task_attachments, time_entries
projects n-n users   (project_user: tagság)
tasks    n-n users   (task_user: felelősök)
tasks    1-n tasks   (parent_id: részfeladat, egy szint)
tasks    n-n tasks   (task_dependencies: mi mire vár)
retainers 1-n projects (karbantartási keret)
tasks    n-1 task_statuses (globális oszlopok)
```

## Táblák

| Tábla                    | Mire való, fontos mezők                                                                                                  |
| ------------------------ | ------------------------------------------------------------------------------------------------------------------------ |
| `roles`                  | `admin`, `staff`, `client`                                                                                               |
| `users`                  | `role_id`, `is_active`, `is_owner`, 2FA mezők, utolsó belépés, `deadline_reminded_on` (utolsó reggeli emlékeztető napja) |
| `workspaces`             | Név, leírás, szín                                                                                                        |
| `projects`               | `workspace_id`, `owner_id`, dátumok, `archived_at`, `status_names`, `hidden_status_ids`                                  |
| `project_user`           | Tagság, `added_by`                                                                                                       |
| `task_statuses`          | `position`, `is_default`, `is_completed`                                                                                 |
| `tasks`                  | Lásd lent                                                                                                                |
| `task_user`              | Felelősök, `assigned_by`                                                                                                 |
| `task_comments`          | `body`, `is_internal`, `mentions` (felhasználó azonosítók)                                                               |
| `task_attachments`       | Eredeti név, tárolt útvonal, típus, méret, SHA-256, `is_internal`                                                        |
| `time_entries`           | `started_at`, `ended_at` (futónál üres), `duration_seconds`, `note`                                                      |
| `task_templates`         | Feladatsablon, `due_in_days`, `subtasks` (címek listája)                                                                 |
| `project_templates`      | Projekt sablon, `status_names`, `hidden_status_ids`                                                                      |
| `project_template_tasks` | A sablon feladatai, `start_offset_days`, `due_offset_days`                                                               |
| `code_snippets`          | Saját kódok, `user_id`, `language`, `folder`, `is_pinned`                                                                |
| `task_change_digests`    | Még ki nem küldött változások, címzettenként és projektenként egy sor                                                    |
| `notifications`          | A harang értesítései, `data` JSON: típus, feladat, projekt; az olvasott 90 nap után törlődik                             |
| `retainers`              | Karbantartási keret: `monthly_minutes`, `warning_percent`, `is_active`                                                   |
| `retainer_alerts`        | Melyik keretnél, hónapban és szinten szóltunk már                                                                        |
| `task_dependencies`      | A `task_id` a `depends_on_id` elkészültére vár                                                                           |
| `remote_backup_files`    | Mi van már fent a Google Drive-on, fájlazonosítóval és ellenőrző összeggel                                               |
| `activity_logs`          | Eseménynapló, `event`, tárgy, `project_id`, IP                                                                           |
| `settings`               | Kulcs és titkosított érték: SMTP, Google Drive, jóváhagyás oszlopai                                                      |
| `labels`, `task_labels`  | Címkék (név, szín), minden projektre közösek                                                                             |
| `account_setup_tokens`   | Meghívó linkek tokenjei                                                                                                  |

Laravel saját táblái: `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

### A `tasks` tábla

- Hely: `project_id`, `parent_id`, `status_id`, `position`
- Tartalom: `title`, `description`, `priority`, `start_date`, `due_date`
- Állapot: `completed_at`, a státusz `is_completed` jelzője alapján töltődik
- Ismétlődés: `recurrence`, `recurred_task_id` (a már létrehozott következő)
- Jóváhagyás: `approval_state` (`requested`, `approved`, `changes_requested` vagy üres), kérés és döntés ideje, személye
- Eredet: `source` (`client_report`: ügyfél hibabejelentése), `trashed_via` (projekttel vagy szülővel együtt törölték)
- Szereplők: `owner_id`, `created_by`, `updated_by`

## Szabályok

- **Soft delete**: felhasználó, munkatér, projekt, feladat, hozzászólás, csatolmány. A csatolmány törlése a felületről mégis végleges.
- **Törlésvédelem**: használt státusz és szerepkör, valamint projektet tartalmazó munkatér nem törölhető.
- `created_by` és `updated_by` magától töltődik (`TracksAuthors`).
- A státusz globális. A projekt csak nevet ad neki vagy elrejti, projektenkénti státusztábla nincs.
- A `settings` értékei az `APP_KEY` kulccsal titkosítottak. Ha a kulcs elvész vagy cserélődik, az SMTP jelszót újra meg kell adni, és a 2FA titkok is olvashatatlanná válnak.
- A `status_names` számkulcsos JSON. A kimenetben objektummá kell alakítani, különben a kulcsok elvesznek.

## Alapadatok

A `DatabaseSeeder` ismételten is futtatható: szerepkörök, három státusz (Új, Folyamatban, Kész) és a két induló projekt sablon. A `DemoSeeder` csak helyben működik, élesben hibával leáll.
