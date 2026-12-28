# Nyitott és tervezett dolgok

## A specifikációból még hiányzik

A `feladat.txt` négy fázisából ezek nem készültek el:

| Funkció                | Fázis | Állapot                                                                                         |
| ---------------------- | ----- | ----------------------------------------------------------------------------------------------- |
| Feladatcímkék          | 3     | Tábla és modell kész, felület, útvonal és szűrés nincs                                          |
| Kikapcsolható riportok | 4     | Nincs. Az időmérés adatai megvannak hozzá, összesítő nincs                                      |
| Automatizmusok         | 4     | Általános szabálymotor nincs. Fix automatizmus az ismétlődés és a jóváhagyás utáni oszlopváltás |

## Félkész vagy hiányzó részek

- **Hozzászólás szerkesztése**: nincs, csak törlés.
- **Határidő-emlékeztető**: nincs.
- **Google Drive mentés**: valódi Google fiókkal még nem volt kipróbálva, a tesztek szimulált Google válaszokkal futnak. Sikertelen feltöltésről nem megy értesítés, a hiba a Biztonsági mentések oldalon látszik.
- **Karbantartási keret**: a fel nem használt idő nem vihető át, díjszámítás és ügyfélnek szóló kimutatás nincs.
- **Időmérés kártya**: keskenyebb ablakban a feladat oldalán az „Indítás” gomb kilóg a kártyából.
- **Export és import**: a projekt sablonok, a jóváhagyási állapot és a saját kódok nem mennek át.

## Talált eltérések a kód és a leírás között

1. **Honeypot a fiókbeállításnál.** A `docs/architecture.md` szerint védi, és az űrlap küldi is a mezőket, de az `account-setup.store` útvonal hiányzik a `config/projectmanager.php` `honeypot.routes` listájából, ezért a szerver nem ellenőrzi. A kockázat kicsi: érvényes token és percenkénti 10-es korlát így is kell.
2. **Lejárt jelzés éjfél után.** A lejárt jelölés (`Task::isOverdue`) UTC szerint vált napot, a szűrők és a Saját feladataim budapesti idő szerint. Éjfél után télen egy, nyáron két óráig eltérhetnek. Ugyanez érinti a „héten” szűrő végét és a sablon kezdőnapját.
3. **Kétféle „ezen a héten”.** Az Áttekintés és a projekt szűrője a következő 7 napot, a Saját feladataim a vasárnapig tartó hetet érti rajta.
4. **Az ügyfél nem csak olvas.** A felhasználó űrlap és a `docs/architecture.md` szerint csak olvas, valójában hibát jelent be, hozzászól, fájlt tölt fel és jóváhagyásról dönt.
5. **Elavult részek a `docs/architecture.md` fájlban.** Az adatmodell csak az 1. fázist mutatja.
6. **Hiányzó minták a `.env.example` fájlból**: `TASK_CHANGE_MAIL_ENABLED`, `TASK_CHANGE_MAIL_WINDOW`, `TASK_CHANGE_MAIL_NOTIFY_ADMIN_ACTOR`. Alapértékkel működnek.
7. **A témaváltó szkript tiltva van.** Az `app.blade.php` elején lévő kis szkript nem kap CSP nonce-ot, ezért a böngésző nem futtatja. Sötét rendszertémánál betöltéskor világos villanás lehet.

Egyik sem lett javítva, ez csak feltérképezés volt.

## Eldöntendő

- Mi legyen a következő fejlesztés a fenti listából.

## A kódból nem megállapítható

- Mi fut most élesben, és a december 10-i verzió kikerült-e.
- Fut-e élesben a percenkénti cron.
- Van-e a szerveren composer.
