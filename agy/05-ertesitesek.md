# Értesítések és levelek

Minden felhasználói levél sor (queue) nélkül megy, így nem függ a crontól.

| Levél                | Mikor                                        | Kinek            | Hogyan                                        |
| -------------------- | -------------------------------------------- | ---------------- | --------------------------------------------- |
| Fiókbeállító meghívó | Új fióknál jelszó nélkül, vagy újraküldéskor | A felhasználónak | Azonnal; hiba esetén üzenet és naplóbejegyzés |
| Jelszó-visszaállítás | Elfelejtett jelszónál                        | A fiók címére    | Azonnal                                       |
| @említés             | Hozzászólásban megemlítve                    | Az említettnek   | A válasz elküldése után, és adatbázisba is    |
| Feladatváltozás      | Lásd lent                                    | Lásd lent        | Az első azonnal, a többi összegyűjtve         |
| Karbantartási keret  | A beállított szintnél és 100%-nál            | Adminok, felelős | Időrögzítés után, vagy a 15 perces ellenőrzés |
| Határidő-emlékeztető | Reggel 7 órától, naponta egyszer             | Csapattagoknak   | A 15 perces ütemezéssel, cron kell hozzá      |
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

## Határidő-emlékeztető

- Egy levél a címzetthez rendelt lejárt, mai és holnapi nyitott feladatokról, minden nap, hétvégén is. Ha nincs ilyen, nem megy semmi.
- Csak admin és munkatárs kapja, alapból bekapcsolva. Mindenki kikapcsolhatja a Beállítások, Értesítések oldalon.
- 7:00 és 10:00 között 15 percenként próbálja, a `users.deadline_reminded_on` miatt naponta legfeljebb egyszer megy. Hibás küldést a következő kör újrapróbál.
- `.env`: `DEADLINE_REMINDER_ENABLED`, `DEADLINE_REMINDER_TIME`.

## Értesítési központ

- A harang értesítései a levelektől függetlenül, azonnal megjelennek, akkor is, ha a levelek ki vannak kapcsolva. A módosító a saját változásairól nem kap ilyet.
- Típusok: említés, hozzászólás, jóváhagyás, státusz, egyéb feladatváltozás, karbantartási keret.
- Levélben mindenki típusonként kikapcsolhatja (`users.muted_mails`). A meghívó és a jelszólevél nem kapcsolható ki.
- Nincs élő kapcsolat: a számláló oldalváltáskor frissül.

## Kód

- Harang: `InAppNotifier` (írás) és `NotificationCenter` (olvasás, jogosultság)
- Keret figyelmeztetés: `app/Modules/Retainers/Services/RetainerAlerts.php`
- Címzettek és rögzítés: `app/Modules/Notifications/Services/TaskChangeNotifier.php`
- Emlékeztető: `app/Modules/Notifications/Services/DeadlineReminders.php`
- Kiküldés: `app/Modules/Notifications/Services/TaskChangeDigestSender.php`
- Szövegek: `lang/hu/mail.php`
- SMTP: `app/Modules/Settings/Services/MailSettings.php`
- A levelekben a feladatcím és a név sima szöveg, nem lesz belőle link vagy kép (`Markdown::withSecuredEncoding`).

Figyelem: a helyi adatbázisban valódi SMTP szerver lehet beállítva. Helyi próbánál a levél valódi címre is kimehet.
