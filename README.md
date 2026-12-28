# Projektkezelő

Magyar nyelvű, ClickUp-szerű projekt- és feladatkezelő cPaneles tárhelyre.

**Technológia:** PHP 8.4, Laravel 13, MySQL/MariaDB, Vue 3 + TypeScript, Inertia, Tailwind CSS 4, Vite.

## Funkciók röviden

- Belépés kötelező kétlépcsős azonosítással, spamszűrés, meghívásos fiókok (nincs nyilvános regisztráció), főadmin védelem.
- Szerepkörök: Admin, Munkatárs, Ügyfél, projektszintű hozzáféréssel. Ügyfél elől rejtett belső kommentek és csatolmányok.
- Munkaterek, projektek (tagok, felelős, archiválás, projektenkénti egyedi státusznevek).
- Feladatok státusszal, prioritással, határidőkkel, felelősökkel és részfeladatokkal. Kanban tábla (húzással, alapnézet), naptár, idővonal és lista nézet, feladatfüggőségek a várható csúszásokkal.
- Kommentek @említéssel és értesítéssel, csatolmányok, időmérés (start/stop és kézi), feladatsablonok, ismétlődő feladatok.
- Projekt sablonok (pl. „Új WordPress oldal”, „Havi karbantartás”): oszlopnevek és feladatlista relatív határidőkkel, projekt indítása egy kattintással, meglévő projekt mentése sablonként.
- Projektenkénti oszlopok: a projekt tábláján bármelyik oszlop törölhető (csak abból a projektből, a feladatai áthelyezhetők), a projekt szerkesztésénél visszakapcsolható; a projekt sablonok is megjegyzik.
- Ügyfél jóváhagyás: a munkatárs jóváhagyást kér egy feladatra, az ügyfél „Elfogadom” vagy „Javítást kérek” gombbal dönt, a feladat automatikusan oszlopot vált, mindenki értesítést kap.
- Saját kódjaim: személyes kódtár (snippetek) minden nyelvhez, szintaxiskiemeléssel, mappákkal, nyelv szerinti szűréssel és egy kattintásos másolással.
- Saját feladataim, áttekintő, keresés, N billentyű (új feladat) és Ctrl+K parancspaletta.
- Ügyfél hibabejelentő: képernyőképpel és sürgősséggel, azonnal feladat lesz belőle.
- Havi karbantartási keretek, figyelmeztetéssel, mielőtt elfogynának.
- Értesítési központ haranggal, a levelek típusonként kikapcsolhatók. Lomtár visszaállítással.
- Admin: felhasználók, feladatstátuszok, SMTP tesztlevéllel, napi és kézi adatbázismentés, óránkénti másolat a csatolmányokkal együtt Google Drive-ra, eseménynapló törléssel.
- Világos és sötét (navy/türkiz) téma.

## Dokumentáció

- [Architektúra](docs/architecture.md): modulok, rétegek, adatmodell, biztonság.
- [Fejlesztés](docs/development.md): helyi környezet, parancsok, tesztek, kódminőség.
- [Telepítés cPanelre](docs/deployment-cpanel.md): aldomain, .env, cron, mentés, frissítés.
- [Csomagfrissítés](docs/csomagfrissites.md): Composer és npm csomagok frissítése, biztonsági ellenőrzés.

## Gyors indulás (fejlesztés)

```bash
composer install
npm install
cp .env.example .env   # majd töltsd ki
php artisan key:generate
php artisan migrate --seed
php artisan app:create-admin
npm run build
```

Ellenőrzés egy paranccsal: `composer test` (Pint, PHPStan max szint, Pest).
