# Áttekintés

A Projektkezelő (alkalmazásnév: Honlap-profi Projektkezelő) magyar nyelvű, ClickUp-szerű projekt- és feladatkezelő. Belső munkára és az ügyfelekkel közös munkára készült. Egyetlen cégnek szól, nem több-bérlős SaaS.

## Keretek

- cPaneles tárhelyen, aldomainen fut. A szerveren nincs Node, websocket és állandó háttérfolyamat.
- A frontendet helyben kell lefordítani, a kész `public/build` kerül fel.
- Nincs nyilvános regisztráció, a fiókokat admin hozza létre.
- Az adatbázis UTC-ben tárol, a felület `Europe/Budapest` szerint mutat.

## Technológia

| Réteg     | Mi                                                                |
| --------- | ----------------------------------------------------------------- |
| Backend   | PHP 8.4, Laravel 13, Fortify (belépés, 2FA)                       |
| Frontend  | Vue 3, TypeScript, Inertia 3, Tailwind CSS 4, Vite+               |
| Útvonalak | Wayfinder: típusos útvonal-függvények a frontendhez               |
| Adatbázis | MySQL vagy MariaDB                                                |
| Minőség   | Pest tesztek, PHPStan max szint, Pint, `vp check`, GitHub Actions |

## Kódszerkezet

Minden üzleti terület külön modul az `app/Modules` alatt:

| Modul         | Feladata                                                       |
| ------------- | -------------------------------------------------------------- |
| Account       | Saját profil, jelszócsere, 2FA oldal                           |
| Activity      | Eseménynapló és törlése                                        |
| Attachments   | Feladat-csatolmányok                                           |
| Auth          | Belépés, honeypot, 2FA kötelezés, meghívó link, korlátok       |
| Backups       | Adatbázismentés, másolat Google Drive-ra                       |
| BugReports    | Ügyfél hibabejelentő űrlap                                     |
| Comments      | Hozzászólások, @említés                                        |
| Dashboard     | Áttekintés oldal                                               |
| Labels        | Címkék, csak adatmodell, felület nincs                         |
| Notifications | Értesítési központ, levelek gyűjtése és küldése                |
| Projects      | Projektek, tagság, projektenkénti oszlopok                     |
| Retainers     | Havi karbantartási keretek és figyelmeztetés                   |
| Search        | Keresés, parancspaletta és gyors feladat adatai                |
| Settings      | SMTP és egyéb, titkosítva tárolt beállítások                   |
| Snippets      | Saját kódjaim                                                  |
| Tasks         | Feladatok, státuszok, jóváhagyás, ismétlődés, Saját feladataim |
| Templates     | Feladatsablonok és projekt sablonok                            |
| TimeTracking  | Időmérés                                                       |
| Transfer      | Projektek exportja és importja telepítések között              |
| Trash         | Lomtár: visszaállítás és végleges törlés                       |
| Users         | Felhasználók, szerepkörök, felfüggesztés, admin parancsok      |
| Workspaces    | Munkaterek                                                     |

Rétegek egy modulon belül: `Controllers` (vékony), `Requests` (validáció), `Policies` (jogosultság), `Actions` (egy művelet, tranzakcióban), `Services` (lekérdezés, összetett logika), `Models`, `Resources` (kimenet a felületnek).

Fontos helyek:

- Útvonalak: `routes/web.php`, `routes/settings.php`; ütemezés: `routes/console.php`
- Saját beállítások: `config/projectmanager.php`
- Oldalak: `resources/js/pages`; felületi szövegek: `resources/js/i18n/hu.ts`; szerveroldali szövegek: `lang/hu`

## Fejlesztési szabályok

Ezek a `feladat.txt` specifikációból és a későbbi döntésekből jönnek:

- Új funkció külön modulba, adatbázis-változás csak migrációval, minden új funkcióhoz teszt.
- Minden bemenetet a szerver validál, minden hozzáférést Policy véd.
- Nagyobb fejlesztés előtt rövid műszaki terv, utána teszt, végül dokumentáció.
- Szövegben nincs hosszú gondolatjel.
