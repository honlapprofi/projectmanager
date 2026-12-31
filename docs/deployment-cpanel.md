# Telepítés cPanelre (ihost.hu)

A szerveren nincs szükség Node-ra: a frontendet helyben kell lefordítani, és a kész `public/build` mappát feltölteni.

## 1. Előkészítés a saját gépen

```bash
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

Töltsd fel a teljes projektet (a `node_modules`, `.env`, `tests` és `.git` kivételével) például a `~/projectmanager` mappába, **nem** a `public_html` alá.

## 2. Aldomain és PHP

1. cPanel > Domains: hozd létre az aldomaint (pl. `projekt.example.hu`), a **Document Root** legyen `projectmanager/public`.
2. cPanel > MultiPHP Manager: az aldomainhez PHP 8.4.
3. cPanel > Select PHP Version / Extensions: `pdo_mysql`, `mbstring`, `intl`, `sodium`, `fileinfo`, `openssl` legyen bekapcsolva.
4. cPanel > MultiPHP INI Editor: a csatolmányokhoz `upload_max_filesize = 20M`, `post_max_size = 210M` (10 fájl egyszerre), `max_file_uploads = 20`. A limit az `.env` `ATTACHMENT_MAX_KB` értékével állítható. A fájlok a webrooton kívüli `files/attachments` mappába kerülnek, ezt a mentési tervbe is vegye bele.
5. cPanel > SSL/TLS Status: AutoSSL tanúsítvány az aldomainre. A `public/.htaccess` HTTPS-re irányít.

### A projekt gyökerében lévő .htaccess

A projekt gyökerében lévő `.htaccess` biztonsági háló arra az esetre, ha a Document Root tévesen a projekt mappájára mutatna. Ilyenkor minden kérést tilt, kivéve a `public/` alattiakat. Átírási szabállyal (`RewriteRule ^ - [F]`) tilt, nem `Require all denied` sorral. Az Apache és a LiteSpeed ugyanis a szülőmappák `.htaccess` fájljait is érvényesíti, ezért a `Require all denied` a helyesen beállított `public` webgyökeret is letiltaná: minden kérésre 403 jönne. Az átírási szabályokat viszont mindkét szerver csak a legmélyebb `.htaccess`-ből veszi, így a `public/.htaccess` mellett ez a szabály nem hat. A fájlt ne töröld és ne nevezd át.

Ellenőrzés a telepítés után: `curl -sI https://AZ-ALDOMAIN/robots.txt` válasza 200 legyen.

## 3. Adatbázis

cPanel > MySQL Databases: új adatbázis és felhasználó, minden jogosultsággal az adatbázisra.

## 4. .env

Másold a `.env.example` fájlt `.env` néven, és töltsd ki:

- `APP_URL=https://projekt.example.hu`
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (host általában `localhost`)
- `MAIL_*`: alapértelmezett SMTP (később az Admin > Levelezés oldalon módosítható)
- `BACKUP_MYSQLDUMP_PATH=/usr/bin/mysqldump` (ellenőrzés: `which mysqldump` a cPanel Terminálban)

A fájl jogosultsága legyen `600`.

## 5. Első futtatás (cPanel > Terminal vagy SSH)

```bash
cd ~/projectmanager
php artisan key:generate
php artisan migrate --force
php artisan app:create-admin   # az első admin automatikusan főadmin lesz
php artisan config:cache
php artisan route:cache
php artisan view:cache
chmod -R 775 storage bootstrap/cache files
```

Ha a `php` parancs nem 8.4-es, használd a teljes útvonalat, pl. `/opt/cpanel/ea-php84/root/usr/bin/php`.

## Főadmin

A főadmin (tulajdonos) fiók nem törölhető, nem tiltható le, nem fokozható le, és más admin nem szerkesztheti. Átadása csak a szerveren lehetséges:

```bash
php artisan app:set-owner uj.foadmin@example.hu
```

## 6. Cron (kötelező)

cPanel > Cron Jobs, percenként (`* * * * *`):

```bash
/opt/cpanel/ea-php84/root/usr/bin/php /home/FELHASZNALO/projectmanager/artisan schedule:run >> /dev/null 2>&1
```

Ez futtatja a háttérsort, a feladatváltozás-értesítők tartalék kiküldését (cron nélkül is kimennek), a napi adatbázismentést (`BACKUP_SCHEDULE_TIME`, alapból 02:30 budapesti idő szerint, az utolsó `BACKUP_KEEP` nap, alapból 14, mentései maradnak meg), az óránkénti Google Drive feltöltést, a karbantartási keretek figyelését és a lejárt tokenek takarítását.

## 7. Mentések

A mentések a `files/backups` mappába kerülnek (gzip tömörítve), a webről nem érhetők el. Letöltés: Admin > Biztonsági mentések, jelszó-megerősítés után.

### Másolat Google Drive-ra

Admin > Biztonsági mentések > Google Drive másolat. Az oldal lépésenként leírja a beállítást, röviden:

1. A Google Cloud Console-ban kapcsold be a Google Drive API-t.
2. Az OAuth hozzájárulási képernyőt tedd közzé (In production). Teszt állapotban a hozzáférés 7 nap után lejár.
3. Hozz létre webalkalmazás típusú OAuth klienst az oldalon látható átirányítási címmel.
4. Az azonosítót és a titkot az oldalon add meg, majd csatlakoztasd a fiókot.

Ezután óránként felkerülnek az új adatbázismentések és a csatolmányok. Az adatbázismentésekből a Drive-on is az utolsó `BACKUP_KEEP` nap marad meg, a csatolmányok nem törlődnek. Az alkalmazás csak a saját maga által létrehozott fájlokat látja a Drive-on. Ha a feltöltés hibázik, ezen az oldalon látszik.

**A `.env` fájl nem kerül fel**, mert a benne lévő `APP_KEY` nyitja a titkosított adatokat. Egy példányát őrizd jelszókezelőben: nélküle a 2FA titkok és az SMTP jelszó nem olvashatók vissza.

### Visszaállítás

1. Tedd vissza az eredeti `.env` fájlt.
2. Töltsd vissza az adatbázist: cPanel > phpMyAdmin > Import, vagy

```bash
gunzip < files/backups/backup-....sql.gz | mysql -u FELHASZNALO -p ADATBAZIS
```

3. Töltsd vissza a hiányzó csatolmányokat a Drive-ról:

```bash
php artisan backup:restore-attachments
```

## 8. Frissítés

```bash
php artisan down
git pull                                # vagy az új fájlok feltöltése
rm -f bootstrap/cache/config.php        # minden más artisan parancs előtt
php artisan optimize:clear
# vendor és public/build cseréje, ha változott (a saját gépen előállítva)
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

A `rm -f bootstrap/cache/config.php` nélkül a `migrate` és a többi `artisan` parancs még a régi, gyorsítótárazott beállításokkal futna.

## Hibakeresés

- Naplók: `files/logs/laravel-*.log`
- `APP_DEBUG` élesben mindig `false`.
- 500-as hiba telepítés után: jogosultságok (`storage`, `bootstrap/cache`, `files`) és a `config:cache` újrafuttatása.

## Ha valaki nem tud belépni

Jelszó beállítása parancssorból, rejtett bevitellel (e-mail nélkül is működik):

```bash
php artisan app:reset-password valaki@example.hu            # letiltott fióknál: --activate
php artisan cache:clear                                      # a túl sok próbálkozás miatti zárolás feloldása
```

Ha az e-mail-cím nem létezik, a parancs kiírja a meglévő fiókokat.

## Projektek átvitele egy másik telepítésből (pl. helyiből élesre)

A meglévő adatokat nem írja felül: csak új sorokat hoz létre, új azonosítókkal.

1. A forrásgépen: `php artisan app:export-projects` (csak bizonyos projektek: `--project=3 --project=5`). A csomag a `files/exports/` mappába kerül.
2. A zipet töltsd fel a szerverre, például a `files/exports/` mappába.
3. Próbafuttatás, ami semmit nem ment, csak kiírja, mi kerülne be:
    ```bash
    php artisan app:import-projects files/exports/projektek-....zip --dry-run
    ```
4. Ha rendben van, betöltés: ugyanez `--dry-run` nélkül.

Mit visz át: munkatereket (azonos nevű meglévőbe tölt), projekteket a tagsággal és a projektenkénti státusznevekkel, feladatokat és részfeladatokat a felelősökkel, kommenteket, csatolmányokat a fájlokkal, lezárt időbejegyzéseket, sablonokat (az azonos nevűek kimaradnak). Nem viszi át a jelszavakat, a 2FA adatokat, az eseménynaplót, az értesítéseket és a futó időzítőket.

Felhasználók: e-mail-cím szerint párosít. Akinek nincs párja, a főadminhoz kerül (`--fallback=email` másik fiókot ad meg, `--create-users` jelszó nélküli új fiókot hoz létre munkatárs vagy ügyfél szerepkörrel, admin jogot import soha nem ad, ők `app:reset-password` paranccsal vagy az Admin felületről kapnak jelszót). Átirányítás: `--map=helyi@pelda.hu=eles@pelda.hu`. A státuszokat név szerint párosítja, az eltérést a próbafuttatás jelzi.
