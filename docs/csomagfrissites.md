# Csomagok frissítése és biztonsági ellenőrzés

A PHP csomagokat a Composer, a frontend csomagokat az npm kezeli. A pontos verziókat a `composer.lock` és a `package-lock.json` rögzíti, ezek a repóban vannak. A `vendor` és a `node_modules` mappa nincs a repóban.

## Honnan tudod, hogy frissíteni kell?

1. **GitHub, Security fül** (a repó oldalán: Security > Dependabot alerts). Ha egy használt csomagban ismert biztonsági hiba van, itt jelenik meg. Bekapcsolás egyszer: Settings > Code security > Dependabot alerts és Dependabot security updates legyen Enabled.
2. **GitHub, Pull requests fül.** A Dependabot hetente javaslatot (pull requestet) nyit a frissítésekről (`.github/dependabot.yml`). A tesztek automatikusan lefutnak rajta (Actions fül, zöld pipa = rendben).
3. **Helyben, parancssorból** (az `app` mappában):

```bash
composer audit                 # ismert biztonsági hibák a PHP csomagokban
composer outdated --direct     # mely közvetlen PHP csomagokhoz van újabb verzió
npm audit                      # ismert biztonsági hibák a frontend csomagokban
npm outdated                   # elavult frontend csomagok
```

Helyben a Local PHP 8.4-es binárisát kell használni (lásd `docs/development.md`).

## Frissítés lépésről lépésre

1. Helyben, az `app` mappában:

```bash
composer update                # PHP csomagok frissítése a composer.json határain belül
composer audit                 # ellenőrzés: ne maradjon ismert hiba
npm update                     # csak ha frontend csomagot is frissítesz
npm run build                  # csak ha frontend csomag változott
composer test                  # Pint, PHPStan és az összes teszt
```

2. Ha minden zöld: GitHub Desktop, Commit to main, majd Push origin.
3. Élesen (cPanel Terminal, a projekt mappájában):

```bash
php artisan down
git pull
rm -f bootstrap/cache/config.php                  # minden más artisan parancs előtt
php artisan optimize:clear
composer install --no-dev --optimize-autoloader   # ha van composer a szerveren
php artisan migrate --force
php artisan optimize
php artisan up
```

A `rm -f bootstrap/cache/config.php` a régi, gyorsítótárazott beállításokat törli. Ha kimarad, az `artisan` parancsok (a `migrate` is) még a régi beállításokkal futnak, és hibát adhatnak.

Ha a szerveren nincs `composer` parancs: helyben készíts egy fejlesztői csomagok nélküli `vendor` mappát (`composer install --no-dev --optimize-autoloader`), csomagold `vendor.zip` néven, töltsd fel a cPanel Fájlkezelővel a projekt mappájába, a régi `vendor` mappát töröld, és csomagold ki a zipet ugyanoda. Utána helyben futtasd újra a `composer install` parancsot, hogy a fejlesztői eszközök visszakerüljenek.

Ha frontend csomag is változott, a helyben elkészült `public/build` mappát is fel kell tölteni (zip, kicsomagolás a `public` mappába a régi `build` helyére).

## Főverzió (pl. Laravel 13 → 14)

A `composer update` főverziót nem lép. Erre külön, tervezetten kerüljön sor (új ág, frissítési útmutató, teljes tesztelés).
