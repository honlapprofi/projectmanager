# Architektúra

## Rétegek

A kód üzleti területenként modulokra bomlik (`app/Modules/<Modul>`). Egy modul a saját modelljeit, vezérlőit, kéréseit, jogosultságait és szolgáltatásait tartalmazza. Az `app/` szintjén csak a közös elemek vannak (alap `Controller`, közös middleware-ek, `Support` segédosztályok, szolgáltató osztályok).

```
app/
  Http/                 közös middleware (biztonsági fejlécek, Inertia megosztott adatok)
  Providers/            alkalmazás, Fortify
  Support/              közös segédek (Cast, TracksAuthors)
  Modules/
    Account/            saját profil, jelszó, 2FA oldal
    Activity/           eseménynapló (ActivityLogger szolgáltatás)
    Auth/               belépés, honeypot, 2FA-kötelezés, meghívó
    Attachments/        feladat-csatolmányok
    Backups/            mysqldump mentés, letöltés, másolat Google Drive-ra
    BugReports/         ügyfél hibabejelentő, feladat lesz belőle
    Calendar/           közös naptár az összes látható projekt dátumaival
    Comments/           hozzászólások, @említés
    Dashboard/          áttekintő
    Notifications/      értesítési központ, összegyűjtött levelek
    Projects/           projektek, tagság
    Retainers/          havi karbantartási keretek, figyelmeztetés
    Search/             keresés
    Settings/           SMTP beállítások (titkosítva az adatbázisban)
    Snippets/           Saját kódjaim: személyes kódrészletek (csak a tulajdonos látja)
    Tasks/              feladatok, státuszok, szűrés, függőségek, idővonal
    Templates/          feladat- és projekt sablonok
    TimeTracking/       időmérés
    Transfer/           projektek exportja és importja
    Trash/              lomtár
    Users/              felhasználók, szerepkörök, admin parancs
    Workspaces/         munkaterek
    Labels              csak adatmodell
```

Egy modulon belül:

| Mappa          | Szerep                                               |
| -------------- | ---------------------------------------------------- |
| `Models/`      | Eloquent modellek, scope-ok (pl. `visibleTo($user)`) |
| `Controllers/` | vékony vezérlők: jogosultság, kérés, válasz          |
| `Requests/`    | FormRequest validáció és jogosultság                 |
| `Actions/`     | egy üzleti művelet = egy osztály, tranzakcióban      |
| `Services/`    | lekérdezések, összetettebb logika                    |
| `Policies/`    | jogosultsági szabályok                               |
| `Resources/`   | API/Inertia kimenet (csak a szükséges mezők)         |

## Jogosultság

- **Admin:** mindenhez hozzáfér, kezeli a felhasználókat és a rendszerbeállításokat.
- **Munkatárs:** projektet hozhat létre, és azokban dolgozik, amelyeknek tagja. A projektet a felelőse vagy admin szerkesztheti.
- **Ügyfél:** csak azokat a projekteket látja, amelyekhez hozzáadták, ott hozzászólhat, fájlt tölthet fel, hibát jelenthet be és dönthet a jóváhagyásról.

A láthatóságot minden lekérdezés a `visibleTo` scope-pal szűri, a műveleteket Policy-k védik. Archivált projektben nem lehet feladatot módosítani.

## Adatmodell (1. fázis)

`roles`, `users`, `workspaces`, `projects`, `project_user`, `task_statuses`, `tasks` (`parent_id` alfeladatokhoz, `position` a későbbi kanbanhoz), `task_user`, `labels`, `task_labels`, `task_comments` (`is_internal`: ügyfél soha nem látja a belső megjegyzést), `task_attachments`, `activity_logs`, `notifications`, `settings`, `account_setup_tokens`.

Szabályok: idegen kulcsok, indexek a gyakran szűrt mezőkön, soft delete az üzleti adatoknál, `created_by` és `updated_by` automatikusan kitöltve, tranzakciók az összefüggő módosításoknál.

## Idő és nyelv

Az adatbázis UTC-ben tárol, a felület `Europe/Budapest` időzónában és magyar formátumban jelenít meg. A szerveroldali szövegek a `lang/hu/*.php`, a felület szövegei a `resources/js/i18n/hu.ts` fájlban vannak. Új nyelv ugyanilyen szerkezetű fájlokkal vehető fel.

## Biztonság

- Argon2id jelszó-hash, szigorú jelszószabály éles környezetben (12+ karakter, kis- és nagybetű, szám, jel).
- Kötelező kétlépcsős azonosítás (`AUTH_REQUIRE_2FA=all|admins|none`), helyreállító kódokkal.
- Honeypot a belépésen, jelszó-visszaállításon és fiókbeállításon: rejtett mező és titkosított időbélyeg (min. 2 mp).
- Belépési korlátozás e-mail + IP alapon, időzítés-kiegyenlítés nem létező fióknál, a jelszó-visszaállítás nem árulja el, létezik-e a cím.
- Próbálkozási korlátok: általános korlát minden webes kérésre (percenként 240), és szigorúbb (percenként 10) az elfelejtett jelszó, a jelszó-visszaállítás, a jelszó-megerősítés és a kétlépcsős azonosítás kezelése útvonalain (`ThrottleAuthEndpoints`).
- Letiltott felhasználó azonnal kijelentkeztetve; jelszócsere után a többi munkamenet törlődik.
- Érzékeny admin műveletekhez (mentés letöltése, 2FA visszaállítása) újra meg kell adni a jelszót.
- Titkosított munkamenet, Secure sütik, CSP noncével, HSTS, X-Frame-Options, Referrer-Policy, Permissions-Policy.
- A privát fájlok (mentések, naplók, csatolmányok) a `files/` mappában, a webes gyökéren kívül vannak.
- Minden fontos esemény az eseménynaplóba kerül.

## Háttérfeladatok

Websocket nincs. Az ütemezett feladatokat (napi mentés, óránkénti Google Drive másolat, karbantartási keretek figyelése, takarítás) egyetlen percenkénti cron futtatja: `php artisan schedule:run`.

A felhasználóknak szóló levelek nem függenek a crontól: a meghívó azonnal megy, az @említés és a feladatváltozás-értesítő pedig a válasz elküldése után, ugyanabban a PHP-folyamatban, sor nélkül. Feladatváltozásnál (létrehozás, státusz, Tábla-húzás, felelős, határidő, prioritás, cím, törlés, hozzászólás) a feladat felelősei, létrehozója, a projekt felelőse és a másik fél (munkatárs módosításakor a projekt ügyfelei, ügyfél hozzászólásakor a főadmin) kapnak levelet. A módosító adminisztrátor a saját változásairól is kap levelet (kikapcsolható: `TASK_CHANGE_MAIL_NOTIFY_ADMIN_ACTOR=false`), más módosító nem, a felfüggesztett felhasználók pedig soha. Címzettenként és projektenként az első változás azonnal megy, a következő `TASK_CHANGE_MAIL_WINDOW` percben (alapból 5) érkezők egy összefoglalóba gyűlnek (`task_change_digests` tábla), amelyet bármely későbbi webes kérés vége vagy a cron (`notifications:send-task-changes`) küld ki. Kikapcsolás: `TASK_CHANGE_MAIL_ENABLED=false`.

Felfüggesztés: az Admin > Felhasználók oldalon. Semmit nem töröl, a fiók nem tud belépni, a munkamenetei és a "maradjak bejelentkezve" sütije érvénytelenné válik, értesítőt nem kap; feloldással minden visszaáll. A főadmin és a saját fiók nem függeszthető fel.
