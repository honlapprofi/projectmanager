# Fejlesztés

## Követelmények

PHP 8.4 (pdo_mysql, sodium/argon2, intl, mbstring), Composer, Node 22+, MySQL 8 vagy MariaDB 10.6+.

A helyi gépen a Local (Flywheel) `projectmanager` oldala fut: https://projectmanager.local, a `public/` mappa a Local oldal `app/public` helyére van linkelve. A levelek a Local beépített Mailpit felületén látszanak.

## Első indítás

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan db:seed --class=Database\\Seeders\\DemoSeeder   # csak helyi demóadat
npm run build        # vagy: npm run dev
```

Demó belépés (csak helyi adatbázisban): `admin@projectmanager.local` / `password`. Első belépéskor a rendszer kéri a kétlépcsős azonosítás beállítását.

## Parancsok

| Parancs                                      | Mit csinál                                                                                           |
| -------------------------------------------- | ---------------------------------------------------------------------------------------------------- |
| `composer test`                              | Pint ellenőrzés, PHPStan (max szint), Pest tesztek                                                   |
| `composer lint`                              | PHP kódformázás javítása (Pint)                                                                      |
| `npm run check`                              | frontend lint és formázás (Vite+ lint, ESLint-kompatibilis szabályok, Prettier-kompatibilis formázó) |
| `npm run types:check`                        | TypeScript ellenőrzés (vue-tsc)                                                                      |
| `npm run build`                              | éles frontend build a `public/build` mappába                                                         |
| `php artisan wayfinder:generate --with-form` | típusos útvonal-függvények a frontendhez                                                             |
| `php artisan app:create-admin`               | admin felhasználó létrehozása                                                                        |
| `php artisan backup:database`                | azonnali adatbázismentés                                                                             |

## Tesztek

A tesztek a `projectmanager_test` MySQL adatbázist használják (`phpunit.xml`), a `.env` kapcsolati adataival. Létrehozás:

```sql
CREATE DATABASE projectmanager_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

A Feature tesztek lefedik a belépést, honeypotot, 2FA-kötelezést, jelszó-visszaállítást, meghívót, a jogosultságokat, a projekteket és feladatokat, az admin felületeket, a mentéseket és a biztonsági fejléceket.

## Új funkció hozzáadása

1. Migráció a `database/migrations` alatt (soha ne módosíts éles adatbázist kézzel).
2. Modell, Policy, FormRequest, Action a megfelelő modulban.
3. Vékony vezérlő és útvonal a `routes/web.php` fájlban.
4. Vue oldal a `resources/js/pages` alatt, szövegek a `resources/js/i18n/hu.ts` fájlba.
5. Pest teszt, majd `composer test` és `npm run check`.
