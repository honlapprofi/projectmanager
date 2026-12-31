# Ütemezett feladatok és parancsok

A szerveren egyetlen percenkénti cron futtatja a `php artisan schedule:run` parancsot. Az ütemezés a `routes/console.php` fájlban van.

| Feladat                           | Mikor                              | Mit csinál                                          |
| --------------------------------- | ---------------------------------- | --------------------------------------------------- |
| `queue:work --stop-when-empty`    | Percenként                         | A háttérsor ürítése, jelenleg semmi nem használja   |
| `notifications:send-task-changes` | Percenként                         | Esedékes feladatváltozás-levelek, tartalék út       |
| `notifications:remind-deadlines`  | 7:00 és 10:00 között 15 percenként | Reggeli határidő-emlékeztető, fejenként naponta egy |
| `backup:database`                 | Naponta 02:30 (budapesti idő)      | Adatbázismentés, az utolsó 14 nap marad meg         |
| `backup:drive`                    | Óránként, 45 perckor               | Új mentések és csatolmányok a Google Drive-ra       |
| `retainers:check`                 | 15 percenként                      | Karbantartási keretek figyelmeztetése               |
| `notifications:prune`             | Naponta                            | Régi értesítések törlése                            |
| `auth:clear-resets`               | Naponta                            | Lejárt jelszó-visszaállító tokenek törlése          |
| `auth:clear-resets invitations`   | Naponta                            | Lejárt meghívó tokenek törlése                      |
| `queue:prune-failed --hours=720`  | Naponta                            | 30 napnál régebbi hibás háttérfeladatok törlése     |

Cron nélkül a levelek kimennek, de nincs automatikus mentés, és a gyűjtött levelek csak akkor indulnak, ha valaki használja a rendszert.

## Saját parancsok

| Parancs                           | Mire jó                                                             |
| --------------------------------- | ------------------------------------------------------------------- |
| `app:create-admin`                | Admin létrehozása, az alapadatokat is feltölti                      |
| `app:set-owner {email}`           | Főadmin kijelölése vagy átadása                                     |
| `app:reset-password {email}`      | Jelszó beállítása; `--activate` a felfüggesztett fiókot is feloldja |
| `backup:database`                 | Azonnali adatbázismentés                                            |
| `backup:drive`                    | Azonnali feltöltés a Google Drive-ra                                |
| `backup:restore-attachments`      | Hiányzó csatolmányok visszatöltése a Drive-ról                      |
| `notifications:send-task-changes` | Esedékes értesítők kiküldése                                        |
| `notifications:remind-deadlines`  | A mai emlékeztetők kiküldése annak, aki ma még nem kapott           |
| `app:export-projects`             | Projektek zipbe; `--project=3` csak a megadottat                    |
| `app:import-projects {zip}`       | Betöltés; előbb mindig `--dry-run` kapcsolóval                      |

Az import további kapcsolói: `--map=regi@pelda.hu=uj@pelda.hu`, `--fallback=email`, `--create-users`, `--force`. Import admin jogot soha nem ad.
