/**
 * Magyar felületi szövegek. A kulcsok szerkezete minden nyelvi fájlban azonos.
 * Helyettesítés: `:nev` formában, pl. t('search.hint', { min: 2 }).
 */
export const hu = {
    nav: {
        group_main: 'Munka',
        group_admin: 'Adminisztráció',
        dashboard: 'Áttekintés',
        search: 'Keresés',
        workspaces: 'Munkaterek',
        projects: 'Projektek',
        users: 'Felhasználók',
        task_statuses: 'Feladatstátuszok',
        mail_settings: 'Levelezés (SMTP)',
        backups: 'Biztonsági mentések',
        activity: 'Eseménynapló',
        settings: 'Beállítások',
        logout: 'Kijelentkezés',
    },
    common: {
        actions: 'Műveletek',
        back: 'Vissza',
        breadcrumbs: 'Morzsamenü',
        cancel: 'Mégse',
        close: 'Bezárás',
        confirm: 'Megerősítés',
        continue: 'Tovább',
        custom_color: 'Egyedi szín',
        delete: 'Törlés',
        edit: 'Szerkesztés',
        more_actions: 'További műveletek',
        no_results: 'Nincs találat.',
        none: 'Nincs',
        pick_color: 'Szín kiválasztása: :color',
        save: 'Mentés',
        search_people: 'Személy keresése…',
        system: 'Rendszer',
        updated: 'Módosítva',
        view_all: 'Összes megtekintése',
    },
    fields: {
        assignees: 'Felelősök',
        color: 'Szín',
        current_password: 'Jelenlegi jelszó',
        description: 'Leírás',
        due_date: 'Határidő',
        email: 'E-mail-cím',
        encryption: 'Titkosítás',
        from_address: 'Feladó e-mail-címe',
        from_name: 'Feladó neve',
        host: 'Szerver (host)',
        name: 'Név',
        new_password: 'Új jelszó',
        owner: 'Felelős vezető',
        password: 'Jelszó',
        password_confirmation: 'Jelszó megerősítése',
        port: 'Port',
        position: 'Sorrend',
        priority: 'Prioritás',
        role: 'Szerepkör',
        start_date: 'Kezdés',
        status: 'Státusz',
        title: 'Cím',
        username: 'Felhasználónév',
        workspace: 'Munkatér',
    },
    priority: {
        low: 'Alacsony',
        normal: 'Normál',
        high: 'Magas',
        urgent: 'Sürgős',
    },
    due: {
        none: 'Nincs határidő',
        today: 'Ma esedékes',
        tomorrow: 'Holnap esedékes',
        overdue_days: ':days napja lejárt',
    },
    pagination: {
        label: 'Lapozás',
        summary: ':from–:to / :total találat',
    },
    roles: {
        admin: 'Admin',
        staff: 'Munkatárs',
        client: 'Ügyfél',
    },
    dashboard: {
        title: 'Áttekintés',
        subtitle_assigned: 'A neked kiosztott, nyitott feladatok',
        subtitle_projects: 'A projektjeid állása',
        upcoming: 'Közelgő határidők',
        no_upcoming: 'Nincs közelgő határidős feladatod.',
        no_upcoming_hint:
            'Ha valaki feladatot oszt rád határidővel, itt fog megjelenni.',
        recent: 'Legutóbb módosított feladatok',
        no_recent: 'Még nincs módosított feladat.',
        active_projects: 'Aktív projektek',
        no_projects: 'Még nem vagy tagja egy projektnek sem.',
        stats: {
            open_tasks: 'Nyitott feladataim',
            overdue: 'Lejárt',
            due_this_week: 'Ezen a héten esedékes',
            active_projects: 'Aktív projektek',
        },
    },
    workspaces: {
        title: 'Munkaterek',
        description:
            'A munkaterek csoportosítják a projekteket, például ügyfelenként vagy részlegenként.',
        create: 'Új munkatér',
        edit: 'Munkatér szerkesztése',
        form_description: 'Add meg a munkatér nevét, leírását és színét.',
        empty: 'Még nincs munkatér.',
        empty_hint: 'Az adminisztrátor hozhat létre munkatereket.',
        empty_hint_admin:
            'Hozd létre az első munkateret, és rendeld hozzá a projekteket.',
        projects_count: ':count projekt',
        open_projects: 'Projektek megnyitása',
        delete_title: 'Munkatér törlése',
        delete_description:
            'Csak üres munkatér törölhető. A művelet nem vonható vissza.',
    },
    projects: {
        title: 'Projektek',
        description: 'Azok a projektek, amelyekhez hozzáférésed van.',
        create: 'Új projekt',
        edit: 'Projekt szerkesztése',
        form_description:
            'A projekt adatai és a hozzáféréssel rendelkező tagok.',
        all_workspaces: 'Minden munkatér',
        search_placeholder: 'Projekt keresése…',
        status_active: 'Aktív',
        status_archived: 'Archivált',
        archive: 'Archiválás',
        restore: 'Visszaállítás',
        empty: 'Nincs megjeleníthető projekt.',
        empty_hint: 'Ha hozzáadnak egy projekthez, itt fogod látni.',
        empty_hint_create:
            'Hozd létre az első projektet, és add hozzá a tagokat.',
        members: 'Tagok',
        members_hint:
            'Csak a tagok látják a projektet és a feladatait. A felelős vezető mindig tag.',
        members_count: ':count tag',
        owner_me: 'Én vagyok a felelős',
        tasks_done: ':done / :total feladat kész',
        delete_title: 'Projekt törlése',
        delete_description:
            'A projekt és minden feladata a lomtárba kerül. Biztosan folytatod?',
    },
    tasks: {
        views: {
            label: 'Nézet',
            list: 'Lista',
            board: 'Tábla',
            calendar: 'Naptár',
        },
        board: {
            empty_column: 'Nincs feladat ebben az oszlopban.',
        },
        calendar: {
            today: 'Ma',
            previous: 'Előző hónap',
            next: 'Következő hónap',
            empty: 'Ebben a hónapban nincs határidős feladat.',
        },
        create: 'Új feladat',
        create_title: 'Új feladat létrehozása',
        edit_title: 'Feladat szerkesztése',
        form_description:
            'Add meg a feladat adatait. A felelősök csak a projekt tagjai közül választhatók.',
        title_placeholder: 'Mit kell elvégezni?',
        description_placeholder: 'Részletek, teendők, hivatkozások…',
        no_description: 'Nincs leírás.',
        search_placeholder: 'Feladat keresése…',
        empty: 'Ebben a projektben még nincs feladat.',
        empty_hint: 'Hozd létre az első feladatot a fenti gombbal.',
        empty_filtered: 'Nincs a szűrésnek megfelelő feladat.',
        subtasks: 'Részfeladatok',
        subtasks_count: ':count részfeladat',
        no_subtasks: 'Nincs részfeladat.',
        add_subtask: 'Részfeladat hozzáadása',
        activity: 'Előzmények',
        completed_at: 'Elkészült',
        created_by: 'Létrehozta: :name, :date',
        updated_by: 'Utoljára módosította: :name, :date',
        delete_title: 'Feladat törlése',
        delete_description:
            'A feladat és részfeladatai törlődnek. Biztosan folytatod?',
        filter: {
            all_statuses: 'Minden státusz',
            all_priorities: 'Minden prioritás',
            all_assignees: 'Minden felelős',
            mine: 'Csak az enyéim',
            any_due: 'Bármilyen határidő',
            overdue: 'Lejárt',
            today: 'Ma esedékes',
            week: 'Ezen a héten',
            no_due: 'Nincs határidő',
            show_completed: 'Kész feladatok is',
            reset: 'Szűrők törlése',
        },
        sort: {
            label: 'Rendezés',
            position: 'Egyéni sorrend',
            due_date: 'Határidő',
            priority: 'Prioritás',
            title: 'Cím',
            created_at: 'Létrehozás ideje',
            direction: 'Irány',
            asc: 'Növekvő',
            desc: 'Csökkenő',
        },
    },
    statuses: {
        title: 'Feladatstátuszok',
        description:
            'A feladatok lehetséges állapotai. Pontosan egy alapértelmezett státusz van.',
        create: 'Új státusz',
        edit: 'Státusz szerkesztése',
        form_description:
            'A név, a szín és a sorrend minden projektre érvényes.',
        default: 'Alapértelmezett',
        completed: 'Lezáró',
        is_default: 'Új feladatok alapértelmezett státusza',
        is_completed: 'Ebbe a státuszba kerülve a feladat késznek számít',
        tasks_count: ':count feladat',
        delete_title: 'Státusz törlése',
        delete_description:
            'Csak olyan státusz törölhető, amelyet egy feladat sem használ.',
    },
    users: {
        title: 'Felhasználók',
        description:
            'Regisztráció nincs: a fiókokat az adminisztrátor hozza létre.',
        create: 'Új felhasználó',
        create_description:
            'Ha nem adsz meg jelszót, a felhasználó e-mailben kap egy beállító linket.',
        edit: 'Felhasználó szerkesztése',
        search_placeholder: 'Név vagy e-mail-cím…',
        all_roles: 'Minden szerepkör',
        active: 'Aktív',
        inactive: 'Letiltva',
        last_login: 'Utolsó belépés',
        never: 'Még soha',
        two_factor: 'Kétlépcsős azonosítás',
        two_factor_on: 'Bekapcsolva',
        two_factor_off: 'Nincs beállítva',
        password_hint_create:
            'Hagyd üresen, ha a felhasználó maga állítja be (meghívó e-mail).',
        password_hint_edit:
            'Csak akkor töltsd ki, ha új jelszót akarsz megadni.',
        owner: 'Főadmin',
        owner_hint:
            'Ez a főadmin fiók: nem törölhető, nem tiltható le és nem fokozható le. Adatait csak a főadmin módosíthatja.',
        self_hint: 'A saját szerepkörödet és állapotodat nem módosíthatod.',
        send_invitation: 'Meghívó küldése',
        resend_invitation: 'Beállító link újraküldése',
        reset_two_factor: 'Kétlépcsős azonosítás visszaállítása',
        reset_two_factor_description:
            'A felhasználónak a következő belépéskor újra be kell állítania a hitelesítő alkalmazást.',
        actions_title: 'Fiókműveletek',
        delete_title: 'Felhasználó törlése',
        delete_description:
            'A felhasználó nem tud többé belépni. A korábbi tevékenysége megmarad.',
        role_hint: {
            admin: 'Mindenhez hozzáfér, kezeli a felhasználókat és a rendszerbeállításokat.',
            staff: 'Projekteket hozhat létre, és dolgozhat azokban, amelyeknek tagja.',
            client: 'Csak azokat a projekteket látja, amelyekhez hozzáadták, és csak olvasni tud.',
        },
    },
    mail_settings: {
        title: 'Levelezés (SMTP)',
        description:
            'A rendszerlevelek (jelszó-visszaállítás, meghívó) ezen a szerveren keresztül mennek ki.',
        not_configured:
            'Még nincs beállítva SMTP szerver, ezért a .env fájl beállításai érvényesek.',
        password_kept: 'Hagyd üresen, ha a mentett jelszót megtartanád.',
        save_first:
            'Előbb mentsd a beállításokat, utána küldhetsz tesztlevelet.',
        send_test: 'Tesztlevél küldése magamnak',
        encryption: {
            none: 'Nincs',
            tls: 'STARTTLS (587)',
            ssl: 'SSL/TLS (465)',
        },
    },
    backups: {
        title: 'Biztonsági mentések',
        description:
            'Automatikus adatbázismentés minden nap :time órakor, az utolsó :keep mentés marad meg.',
        create: 'Mentés most',
        download: 'Letöltés',
        empty: 'Még nincs biztonsági mentés.',
        empty_hint:
            'Az első mentés az ütemezett időpontban készül el, vagy indítsd el most.',
        security_note:
            'A mentések a webes könyvtáron kívül tárolódnak. Letöltéshez újra meg kell adnod a jelszavadat.',
        delete_title: 'Mentés törlése',
        delete_description:
            'A mentésfájl véglegesen törlődik. Biztosan folytatod?',
    },
    activity: {
        title: 'Eseménynapló',
        all: 'Minden esemény',
        filter: 'Szűrés eseménytípusra',
        time: 'Időpont',
        user: 'Felhasználó',
        event: 'Esemény',
        description:
            'A rendszerben történt fontos események (belépések, módosítások, törlések).',
        details: 'Részletek',
        purge: 'Napló törlése',
        purge_period: 'Törlendő időszak',
        purge_title: 'Eseménynapló törlése',
        purge_description:
            'Véglegesen törlődnek ezek a bejegyzések: :period. A törlés tényét a napló rögzíti.',
        periods: {
            week: 'Egy hétnél régebbiek',
            two_weeks: 'Két hétnél régebbiek',
            month: 'Egy hónapnál régebbiek',
            all: 'Összes bejegyzés',
        },
        groups: {
            activity: 'Eseménynapló',
            auth: 'Belépés',
            security: 'Biztonság',
            user: 'Felhasználók',
            workspace: 'Munkaterek',
            project: 'Projektek',
            task: 'Feladatok',
            task_status: 'Feladatstátuszok',
            settings: 'Beállítások',
            backup: 'Mentések',
        },
        events: {
            activity: {
                purged: 'Eseménynapló törölve',
            },
            auth: {
                login: 'Bejelentkezés',
                logout: 'Kijelentkezés',
                failed: 'Sikertelen belépés',
                lockout: 'Túl sok belépési kísérlet',
                password_changed: 'Jelszó módosítva',
                password_reset: 'Jelszó visszaállítva',
                account_setup_completed: 'Fiók beállítva',
            },
            security: {
                honeypot_triggered: 'Spamszűrő blokkolt egy űrlapot',
            },
            user: {
                created: 'Felhasználó létrehozva',
                updated: 'Felhasználó módosítva',
                deleted: 'Felhasználó törölve',
                invitation_sent: 'Meghívó elküldve',
                two_factor_reset: 'Kétlépcsős azonosítás visszaállítva',
                owner_set: 'Főadmin kijelölve',
            },
            workspace: {
                created: 'Munkatér létrehozva',
                updated: 'Munkatér módosítva',
                deleted: 'Munkatér törölve',
            },
            project: {
                created: 'Projekt létrehozva',
                updated: 'Projekt módosítva',
                archived: 'Projekt archiválva',
                restored: 'Projekt visszaállítva',
                deleted: 'Projekt törölve',
                members_changed: 'Projekttagok módosítva',
            },
            task: {
                created: 'Feladat létrehozva',
                updated: 'Feladat módosítva',
                status_changed: 'Státusz módosítva',
                deleted: 'Feladat törölve',
            },
            task_status: {
                created: 'Státusz létrehozva',
                updated: 'Státusz módosítva',
                deleted: 'Státusz törölve',
            },
            settings: {
                mail_updated: 'SMTP beállítások módosítva',
                mail_test_sent: 'Tesztlevél elküldve',
            },
            backup: {
                created: 'Mentés elkészült',
                downloaded: 'Mentés letöltve',
                deleted: 'Mentés törölve',
            },
        },
    },
    search: {
        title: 'Keresés',
        placeholder: 'Projektek és feladatok keresése…',
        hint: 'Írj be legalább :min karaktert.',
        results_for: 'Találatok erre: „:term”',
        projects: 'Projektek (:count)',
        tasks: 'Feladatok (:count)',
        no_results: 'Nincs találat.',
        no_results_hint: 'Próbálj rövidebb vagy más kifejezést.',
    },
    auth: {
        back_to_login: 'Vissza a bejelentkezéshez',
        password_policy:
            'Legalább 12 karakter, kis- és nagybetű, szám és írásjel.',
        show_password: 'Jelszó megjelenítése',
        hide_password: 'Jelszó elrejtése',
        login: {
            head: 'Bejelentkezés',
            title: 'Bejelentkezés',
            description: 'Add meg az e-mail-címed és a jelszavad.',
            remember: 'Maradjak bejelentkezve',
            forgot: 'Elfelejtetted a jelszavad?',
            submit: 'Belépés',
            no_registration:
                'Fiókot az adminisztrátor hoz létre. Ha nincs hozzáférésed, fordulj hozzá.',
        },
        forgot: {
            title: 'Elfelejtett jelszó',
            description:
                'Add meg az e-mail-címed, és küldünk egy linket az új jelszó beállításához.',
            submit: 'Link küldése',
        },
        reset: {
            title: 'Új jelszó beállítása',
            description: 'Add meg kétszer az új jelszavadat.',
            submit: 'Jelszó mentése',
        },
        setup: {
            title: 'Fiók beállítása',
            description:
                'Üdv! Állítsd be a jelszavadat, és már be is léphetsz.',
            submit: 'Jelszó beállítása',
        },
        confirm: {
            title: 'Jelszó megerősítése',
            description:
                'Ez egy védett művelet. A folytatáshoz add meg újra a jelszavadat.',
            submit: 'Megerősítés',
        },
        two_factor: {
            head: 'Kétlépcsős azonosítás',
            code_title: 'Hitelesítő kód',
            code_description:
                'Írd be a hitelesítő alkalmazásod által mutatott 6 jegyű kódot.',
            recovery_title: 'Helyreállító kód',
            recovery_description:
                'Írd be az egyik elmentett helyreállító kódodat.',
            recovery_placeholder: 'Helyreállító kód',
            use_code: 'használd a hitelesítő kódot',
            use_recovery: 'használj helyreállító kódot',
            or: 'vagy',
        },
    },
    two_factor: {
        title: 'Kétlépcsős azonosítás',
        description:
            'A belépéshez a jelszavad mellett egy hitelesítő alkalmazás kódja is kell.',
        enabled_text:
            'Be van kapcsolva. Belépéskor a hitelesítő alkalmazásod kódját is kérjük.',
        disabled_text:
            'Kapcsold be, és belépéskor a hitelesítő alkalmazásod (pl. Google Authenticator, 1Password) kódját is kérjük.',
        enable: 'Bekapcsolás',
        disable: 'Kikapcsolás',
        continue_setup: 'Beállítás folytatása',
        required_title: 'Kétlépcsős azonosítás szükséges',
        required_text:
            'A rendszer használatához be kell kapcsolnod a kétlépcsős azonosítást.',
        setup: {
            enable_title: 'Kétlépcsős azonosítás bekapcsolása',
            enable_description:
                'Olvasd be a QR-kódot a hitelesítő alkalmazással, vagy add meg kézzel a kulcsot.',
            verify_title: 'Kód ellenőrzése',
            verify_description:
                'Írd be a hitelesítő alkalmazás által mutatott 6 jegyű kódot.',
            enabled_title: 'Kétlépcsős azonosítás bekapcsolva',
            enabled_description:
                'Mostantól belépéskor a hitelesítő alkalmazásod kódját is kérjük.',
            manual: 'vagy add meg kézzel a kulcsot',
        },
        recovery: {
            title: 'Helyreállító kódok',
            description:
                'Ha elveszíted a telefonodat, ezekkel a kódokkal tudsz belépni. Tárold őket biztonságos helyen.',
            show: 'Kódok megjelenítése',
            hide: 'Kódok elrejtése',
            regenerate: 'Új kódok generálása',
            note: 'Minden kód csak egyszer használható. Új kódok generálásakor a régiek érvénytelenné válnak.',
        },
        errors: {
            qr: 'Nem sikerült betölteni a QR-kódot.',
            key: 'Nem sikerült betölteni a beállító kulcsot.',
            codes: 'Nem sikerült betölteni a helyreállító kódokat.',
        },
    },
    settings: {
        title: 'Beállítások',
        description: 'A profilod és a fiókod biztonsági beállításai.',
        nav: {
            profile: 'Profil',
            security: 'Biztonság',
            appearance: 'Megjelenés',
        },
    },
    profile: {
        title: 'Profil',
        description: 'A neved, ahogy a többiek látják.',
        email_hint: 'Az e-mail-címet csak az adminisztrátor módosíthatja.',
    },
    security: {
        password_title: 'Jelszó módosítása',
        password_description:
            'Hosszú, egyedi jelszót használj. A módosítás után a többi eszközön kijelentkeztetünk.',
    },
    appearance: {
        description: 'Válaszd ki a felület színsémáját.',
        light: 'Világos',
        dark: 'Sötét',
        system: 'Rendszer szerint',
    },
};
