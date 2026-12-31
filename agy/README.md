# A Projektkezelő agya

Ez a mappa a rendszer tudástára: mit tud az alkalmazás, kinek mit szabad, hol van a kódban, és mi hiányzik még. Új fejlesztés előtt innen érdemes indulni.

Állapot: 2026. december 31., a `main` ág alapján, a lomtár, a Google Drive mentés, az értesítési központ, a karbantartási keretek, a hibabejelentő, az idővonal, a címkék, a tömeges műveletek, a határidő-emlékeztető, a heti terheltség és az ügyfél kezdőlap elkészülte után. Ha a leírás és a kód eltér, a kód az igaz.

| Fájl                                         | Miről szól                                              |
| -------------------------------------------- | ------------------------------------------------------- |
| [01-attekintes.md](01-attekintes.md)         | Mi ez, milyen technológiával, hogyan épül fel a kód     |
| [02-funkciok.md](02-funkciok.md)             | Funkciók modulonként, útvonalakkal                      |
| [03-jogosultsagok.md](03-jogosultsagok.md)   | Szerepkörök, ki mit tehet, belépés és biztonság         |
| [04-adatmodell.md](04-adatmodell.md)         | Táblák, kapcsolatok, fontos szabályok                   |
| [05-ertesitesek.md](05-ertesitesek.md)       | Milyen levél mikor, kinek és hogyan megy ki             |
| [06-utemezes.md](06-utemezes.md)             | Percenkénti cron, ütemezett feladatok, saját parancsok  |
| [07-uzemeltetes.md](07-uzemeltetes.md)       | Helyi környezet, telepítés, frissítés, mentés, tesztek  |
| [08-nyitott-dolgok.md](08-nyitott-dolgok.md) | Hiányzó funkciók, talált eltérések, eldöntendő kérdések |

## Karbantartás

- Új funkciónál frissítsd a 02-es fájlt, és ha érintett, a jogosultságot, az adatmodellt és az értesítéseket is.
- Ami elkészült, kerüljön ki a 08-as fájlból.
- Jelszó, kulcs, valódi e-mail-cím ne kerüljön ide.
- Részletes műszaki leírás a `docs/` mappában van.
