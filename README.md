# Projektkezelő

Magyar nyelvű, ClickUp-szerű projekt- és feladatkezelő cPaneles tárhelyre.

**Technológia:** PHP 8.4, Laravel 13, MySQL/MariaDB, Vue 3 + TypeScript, Inertia, Tailwind CSS 4, Vite.

## Mit tud az 1. változat

- Belépés, kilépés, elfelejtett jelszó, kötelező kétlépcsős azonosítás (Google Authenticator és társai) helyreállító kódokkal.
- Spamszűrés a nyilvános űrlapokon (rejtett mező és aláírt időbélyeg), belépési korlátozás, Argon2id jelszó-hash.
- Nincs nyilvános regisztráció: az admin hozza létre a fiókokat, a felhasználó e-mailben kap beállító linket.
- Szerepkörök: Admin, Munkatárs, Ügyfél, plusz projektszintű hozzáférés (csak a tagok látják a projektet).
- Munkaterek, projektek (tagok, felelős, archiválás), feladatok (státusz, prioritás, határidők, felelősök, részfeladatok előkészítve).
- Listanézet szűréssel és rendezéssel, áttekintő (dashboard), keresés.
- Admin felület: felhasználók, feladatstátuszok, SMTP beállítás tesztlevéllel, adatbázismentés letöltéssel, eseménynapló.

## Dokumentáció

- [Architektúra](docs/architecture.md): modulok, rétegek, adatmodell, biztonság.
- [Fejlesztés](docs/development.md): helyi környezet, parancsok, tesztek, kódminőség.
- [Telepítés cPanelre](docs/deployment-cpanel.md): aldomain, .env, cron, mentés, frissítés.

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
