# Üzemeltetés

Teljes lépéssorok: `docs/deployment-cpanel.md`, `docs/development.md`, `docs/csomagfrissites.md`.

## Helyi környezet

- Local by Flywheel szolgálja ki a repó `public` mappáját: `https://projectmanager.local`
- Az artisan, a composer és a tesztek a Local PHP 8.4-es binárisával futnak.
- A tesztek a külön `projectmanager_test` MySQL adatbázist használják, és futáskor ürítik.

## Ellenőrzés

PHP formázás, PHPStan és tesztek:

```bash
composer test
```

Frontend lint és formázás (a markdown fájlokat is ellenőrzi):

```bash
npm run check
```

TypeScript:

```bash
npm run types:check
```

A GitHub Actions minden `main` push és pull request után ugyanezeket futtatja. A Dependabot hetente javasol csomagfrissítést.

## Telepítés élesre

- A Document Root mindig a `public` mappa. A repó többi része a webről nem érhető el.
- A gyökérben lévő `.htaccess` biztonsági háló, ne töröld és ne nevezd át.
- A `.env` jogosultsága legyen 600, `APP_DEBUG=false`.
- PHP beállítás a csatolmányokhoz: `upload_max_filesize = 20M`, `post_max_size = 210M`.

### Mi hogyan jut fel

| Mi             | Út                                                                          |
| -------------- | --------------------------------------------------------------------------- |
| Kód            | `git pull`, vagy a fájlok kézi feltöltése                                   |
| `public/build` | Helyben buildelve, `public-build-DÁTUM.zip`, csak a `build` mappa van benne |
| `vendor`       | Helyben készült `vendor.zip`, vagy composer a szerveren, ha van             |

### Frissítés

```bash
php artisan down
```

```bash
git pull
```

A régi config cache törlése, minden más artisan parancs előtt (enélkül a `migrate` a régi beállításokkal futna):

```bash
rm -f bootstrap/cache/config.php
```

```bash
php artisan optimize:clear
```

Ezután a `vendor` és a `public/build` cseréje, ha változott, majd:

```bash
php artisan migrate --force
```

```bash
php artisan optimize
```

```bash
php artisan up
```

## Az agy/ mappa és a telepítés

- A `public-build-*.zip` és a `vendor.zip` nem tartalmazza, mert csak a saját mappájukat csomagolják.
- `git pull` útján akkor kerül a szerverre, ha a mappa be van commitolva. A webről akkor sem érhető el.
- A teljes projekt kézi feltöltésénél hagyd ki, ugyanúgy, mint a `tests` és a `node_modules` mappát.

## Mentés és visszaállítás

- Megőrzés: az utolsó 14 nap adatbázismentései (`BACKUP_KEEP`), a szerveren és a Drive-on is. Csatolmányt a rendszer a Drive-ról soha nem töröl.
- Napi és kézi adatbázismentés: `files/backups`, gzip, csak a tulajdonos olvashatja.
- Google Drive csatlakoztatva: óránként felkerülnek az új adatbázismentések és a csatolmányok. Beállítás: Admin, Biztonsági mentések.
- A `.env` (benne az `APP_KEY`) szándékosan nem kerül a Drive-ra. Egy példányát őrizd jelszókezelőben, nélküle a titkosított beállítások és a 2FA nem olvashatók.
- Teljes visszaállítás: `.env`, adatbázis, majd `php artisan backup:restore-attachments`. Részletesen: `docs/deployment-cpanel.md`.
- Visszaállítás phpMyAdminnal vagy `mysql` paranccsal, a felületről nincs.

## Hibakeresés

- Napló: `files/logs/laravel-DÁTUM.log`
- 403 minden oldalon: a Document Root vagy a gyökér `.htaccess` hibás.
- 503 csak teljes oldalfrissítéskor: túl hosszú válaszfejléc. A Vite `Link` előtöltési fejléce ezért ki van kapcsolva (`bootstrap/app.php`), a `ResponseHeaderSizeTest` figyeli a méretet.
- 500 telepítés után: a `storage`, `bootstrap/cache`, `files` jogosultsága, majd `php artisan optimize`.
- Nem megy ki levél: Admin, Levelezés, tesztlevél. A hibaüzenet ott látszik.
- Valaki nem tud belépni: `php artisan app:reset-password email`, túl sok próbálkozásnál `php artisan cache:clear`.
