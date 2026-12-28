# Értesítések és levelek

Minden felhasználói levél sor (queue) nélkül megy, így nem függ a crontól.

| Levél                | Mikor                                        | Kinek            | Hogyan                                        |
| -------------------- | -------------------------------------------- | ---------------- | --------------------------------------------- |
| Fiókbeállító meghívó | Új fióknál jelszó nélkül, vagy újraküldéskor | A felhasználónak | Azonnal; hiba esetén üzenet és naplóbejegyzés |
| Jelszó-visszaállítás | Elfelejtett jelszónál                        | A fiók címére    | Azonnal                                       |
| @említés             | Hozzászólásban megemlítve                    | Az említettnek   | A válasz elküldése után, és adatbázisba is    |
| Feladatváltozás      | Lásd lent                                    | Lásd lent        | Az első azonnal, a többi összegyűjtve         |
| SMTP próbalevél      | Az admin gombjára                            | Saját magának    | Azonnal                                       |

## Feladatváltozás-értesítő

**Mi váltja ki:** létrehozás, törlés, státuszváltás, felelős, határidő, prioritás vagy cím változása, hozzászólás, jóváhagyás kérése, visszavonása és eldöntése.

**Mi nem:** a leírás és a kezdő dátum módosítása, projekt létrehozása sablonból, oszlop törlésekor a tömeges áthelyezés, és az ismétlődő feladat következő példánya.

**Kinek megy:**

- a feladat felelőseinek (az éppen levett felelősnek is), tulajdonosának, létrehozójának és a projekt felelősének;
- ha munkatárs vagy admin módosít: a projekt ügyfél tagjainak is;
- ha ügyfél a módosító: a főadminnak is.

**Kinek nem megy:**

- a módosítónak, kivéve ha admin (`TASK_CHANGE_MAIL_NOTIFY_ADMIN_ACTOR=false` kapcsolja ki);
- felfüggesztett felhasználónak;
- ügyfélnek belső hozzászólásról;
- annak, aki ugyanarról a hozzászólásról már említés-levelet kapott;
- annak, aki már nem tagja a projektnek (admin kivétel).

**Gyűjtés:** címzettenként és projektenként az első változás azonnal megy. Az utána 5 percen belül érkezők egy közös levélbe kerülnek (`TASK_CHANGE_MAIL_WINDOW`). Az esedékes levelet bármelyik következő webes kérés vége vagy a cron küldi ki. Teljes kikapcsolás: `TASK_CHANGE_MAIL_ENABLED=false`.

Ha a küldés hibázik, a levél elvész, nincs újrapróbálás. Nyoma a rendszernaplóban és az eseménynaplóban marad (`notification.task_changes_failed`).

## Mi nincs

- Az alkalmazáson belüli értesítésnek nincs felülete. Az @említés bekerül a `notifications` táblába, de sehol nem jelenik meg.
- Felhasználónként nem állítható, ki milyen levelet kér.
- Határidőre emlékeztető levél nincs.

## Kód

- Címzettek és rögzítés: `app/Modules/Notifications/Services/TaskChangeNotifier.php`
- Kiküldés: `app/Modules/Notifications/Services/TaskChangeDigestSender.php`
- Szövegek: `lang/hu/mail.php`
- SMTP: `app/Modules/Settings/Services/MailSettings.php`

Figyelem: a helyi adatbázisban valódi SMTP szerver lehet beállítva. Helyi próbánál a levél valódi címre is kimehet.
