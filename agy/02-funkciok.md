# Funkciók modulonként

A jogosultságok részletesen: [03-jogosultsagok.md](03-jogosultsagok.md).

## Áttekintés (`/dashboard`)

- Négy szám: aktív projektek, nyitott, lejárt és a következő 7 napban esedékes feladatok.
- Közelgő határidők (10), legutóbb módosított feladatok (8), aktív projektek haladással (8).
- A bejelentkezett csapattaghoz rendelt feladatokból számol.

### Ügyfél kezdőlap

Az ügyfél ugyanezen a címen saját oldalt kap (`ClientHome`):

- **Rád vár**: a döntésére váró jóváhagyások, legfelül, egy gombbal.
- **Ezen dolgozunk**: nyitott főfeladatok (10), elöl az, amin már folyik a munka. A döntésére váró itt nem szerepel még egyszer.
- **Elkészült az elmúlt 30 napban** (10), és a projektjei haladása.
- Csak cím, projekt, státusz és dátum megy ki. Felelős, munkaidő, címke és leírás nem.

## Heti terheltség (`/workload`)

- Csapattagonként az adott hét (hétfőtől vasárnapig, budapesti idő) nyitott feladatai naponta, a határidő napja szerint. Lapozható hetenként, a sor lenyitva a feladatokat mutatja.
- Külön szám: a korábbról lejárt (csak az aktuális héten), a már elkezdett, de később lejáró, és a héten esedékesekből már kész.
- A felelős nélküli feladatok külön sorban vannak. Több felelősnél a feladat mindenkinél számít.
- Darabszámot mutat, nem órát, mert a feladatokon nincs időbecslés. A határidő nélküli feladat nem látszik.
- Az admin mindenkit lát, a munkatárs a saját projektjeinek tagjait és feladatait.

## Munkaterek (`/workspaces`)

- A projektek csoportosítása névvel, leírással, színnel.
- Csak üres munkatér törölhető.
- Nem admin csak azt a munkateret látja, amelyben van látható projektje.

## Projektek (`/projects`)

- Név, leírás, szín, munkatér, kezdés, határidő, felelős vezető, tagok.
- A felelős vezető csak admin vagy munkatárs lehet, és mindig tag. Akit kivesznek a projektből, a feladatairól is lekerül.
- Lista: keresés névre, szűrés munkatérre és aktív vagy archivált állapotra.
- Archiválás és visszaállítás. Törléskor a projekt és a feladatai a Lomtárba kerülnek.

### Nézetek egy projekten belül

- **Tábla** (alap): oszloponként egy státusz, húzással mozgatható kártyák oszlopok között és oszlopon belül.
- **Naptár**: havi nézet. A kezdéssel és határidővel is rendelkező feladat több napon átmenő csík a státusza színével, a többi egynapos. Mobilon időrendi lista.
- **Lista**: lapozható (50), státusz szerint is szűrhető, rendezhető, a kész feladatok elrejthetők.
- **Idővonal**: a feladatok sávjai naponként vagy hetenként, a függőségek nyilakkal. Lásd lent.
- Közös szűrők: cím, prioritás, felelős (vagy csak az enyéim), határidő (lejárt, ma, 7 napon belül, nincs), címke.
- A Tábla és a Naptár legfeljebb 500 főfeladatot tölt be.

### Tömeges műveletek

- A Lista nézetben kijelölt feladatok (egyszerre legfeljebb 100) státusza, felelőse és határideje egyszerre módosítható. A felelős lecserélhető, hozzáadható vagy levehető.
- Csak a „Módosítás” gombra történik bármi, és ha egy feladat nem módosítható, egyik sem változik.
- A címzettek feladatonkénti levél helyett egy összesítőt kapnak.

### Projektenkénti oszlopok

- A státuszok globálisak, de a projekt saját nevet adhat nekik, és elrejtheti, ami nem kell.
- A táblán az oszlop ⋯ menüjében az „Oszlop törlése” csak ebből a projektből rejti el az oszlopot. A benne lévő feladatokat át kell helyezni egy másikba, ilyenkor nem megy feladatonkénti levél.
- Visszakapcsolás a projekt szerkesztésénél. Ott csak üres oszlop rejthető el. Egy oszlop mindig marad.
- Ha egy művelet (jóváhagyás, ismétlődés, sablon) rejtett oszlopba tenne feladatot, a legközelebbi látható oszlopba kerül.

## Feladatok (`/tasks/{id}`)

- Cím, leírás, státusz, prioritás (alacsony, normál, magas, sürgős), kezdés, határidő, több felelős (csak projekttag).
- Részfeladatok egy szinten, részfeladatnak nem lehet részfeladata.
- „Lezáró” státuszba kerülve a feladat kész, onnan kivéve újra nyitott.
- A feladatoldalon: szülő, részfeladatok, jóváhagyás, hozzászólások, csatolmányok, időmérés, és az utolsó 20 esemény (ügyfél az eseményeket nem látja).

### Címkék

- Színes címkék a feladatokon, minden projektben ugyanazok. Az admin kezeli őket (`/admin/labels`), a csapat teszi fel a feladatokra. Alapból egy sincs.
- Címke törlésekor a feladat megmarad. Az ismétlődő feladat következő példánya örökli a címkéket.
- Az ügyfél nem látja a címkéket, és szűrni sem tud rájuk.

### Függőségek és idővonal

- A feladat oldalán megadható, melyik feladatokra vár. Csak ugyanannak a projektnek a főfeladatai köthetők össze, körbeérő kapcsolat nem menthető.
- Csak jelez, nem zárol: a várakozó feladat is mozgatható. A kártyán homokóra mutatja, hány nyitott feladatra vár.
- Az idővonal kiszámolja a várható befejezést (`ProjectTimeline`): a nyitott feladat legkorábban ma készül el, a várakozó nem kezdődhet az előzője várható vége előtt, a hossza megmarad. Naptári napokkal számol, hétvégével együtt.
- A „Várható csúszások” megmutatja, melyik feladat késése mit tol el és hány nappal. A feladatok dátumait soha nem írja át.
- A szaggatott keret az eredeti terv. A 30 napnál régebben elkészült és a dátum nélküli feladat nem kap sávot.
- A függőségek nem kerülnek át ismétlődéskor, projekt sablonba és projektátvitelkor.

### Ismétlődő feladatok

- Naponta, hetente, havonta vagy évente. Határidő kell hozzá, részfeladat nem ismétlődhet.
- Befejezéskor létrejön a következő, eltolt dátumokkal, ugyanazokkal a felelősökkel. Egy feladatból csak egyszer.
- A hónap vége nem csúszik át: január 31. után február utolsó napja jön.
- A részfeladatok, hozzászólások és csatolmányok nem kerülnek át a következőbe.

### Ügyfél jóváhagyás

1. Munkatárs vagy admin jóváhagyást kér. Csak akkor lehet, ha a projektnek van aktív ügyfél tagja.
2. A projekt bármelyik ügyfél tagja dönthet, amíg a kérés nyitott.
3. **Elfogadom**: a feladat az elfogadás oszlopába kerül (alapból az első lezáró státusz).
4. **Javítást kérek**: kötelező indoklás, ami ügyfélnek is látható hozzászólás lesz, a feladat a javítás oszlopába kerül (alapból Folyamatban).

A kérés visszavonható, döntés után újra kérhető. A két céloszlop minden projektre közös, az admin a Feladatstátuszok oldalon állítja.

### Saját feladataim (`/my-tasks`)

Nyitott feladatok csoportosítva: lejárt, ma, ezen a héten (vasárnapig), később, határidő nélkül. A státusz innen is váltható. Ügyfélnél a projektjei összes nyitott feladata.

## Hozzászólások

- Legfeljebb 10 000 karakter, @említéssel (legfeljebb 20 projekttag).
- Belső hozzászólást az ügyfél nem lát. Csapattagnál a „Belső” alapból be van kapcsolva.
- Szerkeszteni nem lehet, csak törölni.

## Csatolmányok

- Egyszerre 10 fájl, fájlonként alapból 20 MB (`ATTACHMENT_MAX_KB`).
- Engedélyezett: dokumentumok (pdf, txt, csv, rtf, Office, OpenDocument), képek (jpg, png, gif, webp, heic), zip, mp3, mp4, mov.
- A lemezen véletlen néven, a webes gyökéren kívül, a `files/attachments` mappában vannak. A letöltés jogosultsághoz kötött.
- Lehetnek belsők, ezeket az ügyfél nem látja. A törlés végleges, a fájlt is törli.

## Időmérés

- Indítás és leállítás feladatonként, egyszerre egy futhat. Újat indítva az előző leáll. A futó időzítő a fejlécben látszik.
- Kézi rögzítés: 1 perctől 24 óráig, legfeljebb egy évre visszamenőleg, megjegyzéssel.
- A feladatnál a saját és az összes idő látszik. Projektszintű riport nincs, a havi felhasználást a karbantartási keret mutatja.

## Karbantartási keretek (`/admin/retainers`)

- Havi óraszám, például ügyfelenként. Egy keret több projektet is lefedhet, egy projekt egy kerethez tartozhat.
- A rögzített idő magától fogy belőle, a futó időzítő is. A hónap budapesti idő szerint vált, a maradék nem vihető át.
- A projekt oldalán a munkatárs és az admin látja a felhasználást, az ügyfél nem. Az admin oldal az utolsó 6 hónapot is mutatja.
- Figyelmeztetés a beállított szintnél (alapból 80%) és 100%-nál, szintenként havonta egyszer, az adminoknak és a projekt felelős munkatársának. A keret módosítása után újra szólhat.

## Hibabejelentés (`/bug-report`)

- Csak bejelentkezett ügyfélnek, a saját aktív projektjeihez. A projekt oldaláról is nyitható.
- Rövid leírás, részletek, érintett oldal címe, sürgősség, fájlok (húzással vagy vágólapról beillesztve is).
- Azonnal feladat lesz belőle a projekt alap oszlopában, „Hibabejelentés” jelöléssel, a projekt felelőséhez rendelve. A sürgősség a prioritás.

## Értesítések (`/notifications`)

- Harang a fejlécben olvasatlan számlálóval, külön oldal szűréssel és „mind olvasott” gombbal. A feladat megnyitása olvasottra állítja a hozzá tartozókat.
- A felületen minden értesítés megjelenik, a levelek típusonként kikapcsolhatók (`/settings/notifications`).

## Lomtár (`/trash`)

- Törölt projektek, feladatok, munkaterek és felhasználók, visszaállítással. A projekttel vagy szülővel együtt törölt feladatok azzal együtt jönnek vissza.
- A munkatárs csak azokat a feladatokat látja, amelyeket törölni is tudna. Véglegesen csak admin törölhet, felhasználót senki. A visszaállított felhasználó felfüggesztve tér vissza.
- A projekt oldala és a projektlista magától frissül, amikor visszatérsz a böngészőlapjára vagy a Vissza gombbal lépsz rá, így a másik lapon visszaállított elem azonnal látszik.

## Sablonok

- **Feladatsablon** (`/templates`): cím, leírás, prioritás, határidő napokban, részfeladatok. Új feladatnál választható.
- **Projekt sablon** (`/project-templates`): szín, leírás, oszlopnevek, elrejtett oszlopok és legfeljebb 200 feladat, a projekt kezdőnapjához (ennek hiányában a mai naphoz) számolt dátumokkal.
- Projekt indítása sablonból egy kattintással, meglévő projekt mentése sablonként a ⋯ menüből.
- Két induló sablon: „Új WordPress oldal” (10 feladat, 30 nap) és „Havi karbantartás” (5 havonta ismétlődő feladat).

## Saját kódjaim (`/snippets`)

Személyes kódtár szintaxiskiemeléssel, nyelvvel, mappával, kitűzéssel, másolás gombbal. Mindenki csak a sajátját látja, az admin sem másét. Legfeljebb 1000 kód jelenik meg.

## Naptár (`/calendar`)

- Havi nézet az összes látható, nem archivált projekt időpontjaival: a projektek, a feladatok és a részfeladatok kezdése és határideje.
- Ami kezdést és határidőt is kapott, több napon átmenő csík a projekt színével. Ahol csak az egyik dátum van meg, az egynapos bejegyzés.
- A csík akkor is látszik, ha a hónap előtt kezdődik vagy utána ér véget. A kész feladat áthúzva, a lejárt piros jelzéssel jelenik meg.
- Mobilon időrendi lista. Projektből és feladatból havonta legfeljebb 1000-1000 fér bele, a túllépést felirat jelzi.

## Keresés és gyors műveletek

- **Keresés** (`/search`): projekt neve és leírása, feladat címe és leírása, legalább 2 karaktertől. Hozzászólásban, fájlnévben nem keres.
- **Ctrl+K vagy Cmd+K**: parancspaletta menüpontokkal, élő kereséssel és témaváltással.
- **N**: új feladat bárhonnan, megjegyzi az utolsó projektet.

## Adminisztráció (`/admin/...`)

- **Felhasználók**: létrehozás, szerkesztés, szerepkör, meghívó újraküldése, 2FA visszaállítása, felfüggesztés és feloldás, törlés.
- **Megtekintés az ő szemével**: csak a főadminnak, a Felhasználók lista szem ikonjával. Lásd a jogosultságoknál.
- **Feladatstátuszok**: név, szín, sorrend, alapértelmezett, lezáró; a jóváhagyás céloszlopai. Az alapértelmezett vagy használatban lévő státusz nem törölhető.
- **Címkék**: név és szín, a használat számával.
- **Levelezés (SMTP)**: a felületen mentett érték felülírja a `.env`-et; tesztlevél küldhető.
- **Karbantartási keretek**: lásd fent.
- **Biztonsági mentések**: kézi mentés, letöltés jelszó-megerősítéssel, törlés, Google Drive csatlakoztatása.
- **Eseménynapló**: ki, mikor, mit csinált; szűrhető eseménytípusra; törölhető az egy hétnél, két hétnél, egy hónapnál régebbi vagy az összes bejegyzés. A törlés ténye is naplóba kerül.

## Saját beállítások (`/settings/...`)

Név módosítása (e-mail-címet csak admin cserélhet), jelszócsere, 2FA és helyreállító kódok, világos, sötét vagy rendszer szerinti téma.

## Projektek átvitele

Parancssorból, zip csomaggal: `app:export-projects` és `app:import-projects`. Csak új sorokat hoz létre, meglévőt nem ír felül, és próbafuttatható.

- Átviszi: munkaterek, projektek tagsággal és oszlopbeállítással, feladatok, felelősök, hozzászólások, csatolmányok, lezárt időbejegyzések, feladatsablonok.
- Nem viszi át: címkék, projekt sablonok, függőségek, karbantartási keretek, a hibabejelentés jelölése, jóváhagyási állapot, saját kódok, eseménynapló, értesítések, jelszó és 2FA, futó időzítő.
