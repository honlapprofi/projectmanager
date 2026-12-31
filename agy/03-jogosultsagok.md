# Szerepkörök és jogosultságok

Két dolog dönt: a szerepkör és a projekttagság. A szabályok a modulok `Policies` mappájában vannak, a listákat a `visibleTo` scope szűri.

## Szerepkörök

- **Admin**: minden projektet lát és kezel, és egyedül éri el az Adminisztráció menüt.
- **Munkatárs**: projektet hozhat létre, és azokban dolgozik, amelyeknek tagja.
- **Ügyfél**: a saját projektjeit látja. Feladatot nem módosít, de hibát jelenthet be (ebből feladat lesz), hozzászólhat, fájlt tölthet fel, és dönthet a jóváhagyásról.
- **Főadmin**: egy kijelölt admin (`is_owner`). Nem törölhető, nem függeszthető fel, nem fokozható le, más admin nem szerkesztheti. Az első létrehozott admin kapja, átadni csak parancssorból lehet.

## Ki mit tehet

| Művelet                                     | Admin     | Munkatárs                                   | Ügyfél              |
| ------------------------------------------- | --------- | ------------------------------------------- | ------------------- |
| Projekt megtekintése                        | mind      | ahol tag                                    | ahol tag            |
| Projekt létrehozása                         | igen      | igen                                        | nem                 |
| Projekt szerkesztése, archiválása, oszlopai | igen      | ha ő a felelős vezető                       | nem                 |
| Projekt törlése                             | igen      | nem                                         | nem                 |
| Munkatér kezelése                           | igen      | nem                                         | nem                 |
| Feladat létrehozása, módosítása, mozgatása  | igen      | ahol tag                                    | nem                 |
| Tömeges módosítás                           | igen      | ahol tag                                    | nem                 |
| Feladat törlése                             | igen      | ha ő hozta létre, vagy ő a projekt felelőse | nem                 |
| Címke feltétele, szűrés címkére             | igen      | ahol tag                                    | nem látja           |
| Címkék létrehozása, módosítása, törlése     | igen      | nem                                         | nem                 |
| Heti terheltség                             | mindenki  | a saját projektjei                          | nem                 |
| Feladatfüggőség megadása, törlése           | igen      | ahol tag                                    | csak látja          |
| Törölt elem visszaállítása                  | bármelyik | feladat, amit törölhetne                    | nem                 |
| Végleges törlés a lomtárból                 | igen      | nem                                         | nem                 |
| Hibabejelentés                              | nem       | nem                                         | ahol tag            |
| Karbantartási keret felhasználása           | igen      | ahol tag                                    | nem látja           |
| Karbantartási keret kezelése                | igen      | nem                                         | nem                 |
| Jóváhagyás kérése, visszavonása             | igen      | ahol tag                                    | nem                 |
| Döntés a jóváhagyásról                      | nem       | nem                                         | ahol tag            |
| Hozzászólás                                 | igen      | ahol tag                                    | ahol tag, nem belső |
| Hozzászólás törlése                         | bármelyik | a sajátja                                   | a sajátja           |
| Fájl feltöltése                             | igen      | ahol tag                                    | ahol tag, nem belső |
| Fájl törlése                                | bármelyik | a sajátja, projektfelelősként bármelyik     | a sajátja           |
| Belső hozzászólás és fájl megtekintése      | igen      | ahol tag                                    | nem                 |
| Időmérés                                    | igen      | ahol tag                                    | nem is látja        |
| Időbejegyzés törlése                        | bármelyik | a sajátja                                   | nem                 |
| Sablonok használata, létrehozása            | igen      | igen                                        | nem                 |
| Sablon módosítása, törlése                  | bármelyik | a sajátja                                   | nem                 |
| Saját kódjaim                               | a sajátja | a sajátja                                   | nem                 |
| Adminisztráció menü                         | igen      | nem                                         | nem                 |

Archivált projektben senki nem módosíthat feladatot, nem írhat hozzászólást, nem tölthet fel fájlt és nem mérhet időt. Magát a projektet a felelőse és az admin archiválva is szerkesztheti.

Az ügyfél nem látja mások e-mail-címét és a feladat előzményeit sem.

Az értesítési központ is az aktuális jogosultság szerint szűr: akit kivettek a projektből, a korábbi értesítéseiben sem látja a feladatait.

## Fiókok

- Új fiók: az admin megad egy jelszót, vagy a felhasználó e-mailben kap beállító linket (72 óráig él).
- **Felfüggesztés**: semmi nem törlődik, de a felhasználó azonnal kijelentkezik, nem tud belépni és nem kap levelet. Feloldással minden visszaáll.
- **Törlés**: a Lomtárba kerül, a korábbi munkája megmarad. Admin visszaállíthatja, ilyenkor felfüggesztve tér vissza.
- Saját magát senki nem függesztheti fel, nem törölheti, és a saját szerepkörét sem módosíthatja.

## Megtekintés más felhasználó szemével

- Kizárólag a főadmin indíthatja (`UserPolicy::viewAs`), bármelyik másik aktív felhasználóra. Más admin nem.
- Minden oldal, menü és lista a másik felhasználó jogosultságával jelenik meg. Felül végig sárga sáv mutatja, kinek a nézete, és ott van a visszalépés gombja.
- Belépés nem történik: a munkamenet a főadminé marad, a `ViewAsUser` middleware kérésenként cseréli ki a felhasználót.
- Csak olvasható: a `RestrictViewAs` minden módosító kérést elutasít. A megnyitás adatbázis-írásai a kérés végén visszagördülnek, ezért az értesítés olvasatlan marad, az utolsó belépés nem változik. Új GET oldalnál, amely fájlba ír vagy külső szolgáltatást hív, az útvonalat fel kell venni a tiltott listára.
- Rejtve marad: a Saját kódjaim és a Biztonság oldal, a 2FA adatai, a mentések letöltése és a Drive csatlakoztatása.
- Akinek még nincs 2FA beállítva, annál is a rendes oldalak látszanak, nem a beállításra kényszerítő oldal.
- Az indítás bekerül az eseménynaplóba, amelyet minden admin lát.

## Belépés és biztonság

- Kötelező kétlépcsős azonosítás mindenkinek (`AUTH_REQUIRE_2FA=all|admins|none`). Beállítás nélkül csak a Biztonság oldal érhető el.
- Argon2id jelszó-hash. Élesben legalább 12 karakter, kis- és nagybetű, szám, jel.
- Honeypot (rejtett mező és legalább 2 másodperc kitöltési idő) a belépésnél, az elfelejtett jelszónál és az új jelszó beállításánál.
- Az elfelejtett jelszó mindig ugyanazt válaszolja, így nem derül ki, létezik-e a cím. A link 60 percig él.
- Jelszócsere után a többi eszközön kijelentkeztet.
- Újra jelszót kér: mentés letöltése, 2FA visszaállítása, Biztonság oldal (3 óránként).
- Biztonsági fejlécek: CSP, HSTS, X-Frame-Options, Referrer-Policy, Permissions-Policy.

| Korlát percenként                                            | Érték                               |
| ------------------------------------------------------------ | ----------------------------------- |
| Minden webes kérés                                           | 240                                 |
| Belépés                                                      | 5 fiók és IP szerint, 20 IP szerint |
| 2FA kód                                                      | 5                                   |
| Jelszóműveletek, meghívó, mentés, felfüggesztés, naplótörlés | 10                                  |
| Hozzászólás és jóváhagyási döntés                            | 30                                  |
| Fájlfeltöltés                                                | 20                                  |
