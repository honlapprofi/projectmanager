<?php

declare(strict_types=1);

return [
    'greeting' => 'Kedves :name!',
    'salutation' => "Üdvözlettel:\n:app",
    'account_setup' => [
        'subject' => 'Elkészült a fiókja: :app',
        'intro' => 'Létrehoztuk a fiókját a(z) :app rendszerben. A belépéshez először állítson be egy jelszót.',
        'action' => 'Jelszó beállítása',
        'expiry' => 'A link :hours óráig érvényes.',
        'two_factor' => 'Első belépéskor a rendszer kéri a kétlépcsős azonosítás (pl. Google Authenticator) beállítását.',
    ],
    'mention' => [
        'subject' => 'Megemlítették egy hozzászólásban: :task',
        'intro' => ':author megemlítette Önt egy hozzászólásban a(z) „:task” feladatnál.',
        'action' => 'Hozzászólás megnyitása',
    ],
    'deadlines' => [
        'subject' => 'Határidők: :summary',
        'intro' => 'Ezeknek a feladatoknak lejárt a határidejük, vagy hamarosan esedékesek:',
        'groups' => [
            'overdue' => 'Lejárt (:count)',
            'today' => 'Ma esedékes (:count)',
            'tomorrow' => 'Holnap esedékes (:count)',
        ],
        'short' => [
            'overdue' => ':count lejárt',
            'today' => ':count mai',
            'tomorrow' => ':count holnapi',
        ],
        'line' => ':title (:project)',
        'line_overdue' => ':title (:project), határidő: :due',
        'more' => '…és még :count feladat.',
        'action' => 'Saját feladataim megnyitása',
        'footer' => 'Ezt a levelet a Beállítások, Értesítések oldalon lehet kikapcsolni.',
    ],
    'task_changes' => [
        'subject' => 'Változás a(z) „:project” projektben',
        'intro' => '{1} A(z) „:project” projektben a következő változás történt:|[2,*] A(z) „:project” projektben :count változás történt:',
        'line' => '„:task”: :change (:actor, :time)',
        'created' => 'új feladat',
        'reported' => 'új hibabejelentés',
        'deleted' => 'törölve',
        'updated' => 'módosítva',
        'approval_requested' => 'jóváhagyást kértünk, kérjük, nézze meg, és fogadja el, vagy kérjen javítást',
        'approval_cancelled' => 'a jóváhagyás kérése visszavonva',
        'approved' => 'az ügyfél elfogadta',
        'changes_requested' => 'az ügyfél javítást kért',
        'status' => 'állapot: :from → :to',
        'assignees' => 'felelős: :from → :to',
        'due_date' => 'határidő: :from → :to',
        'priority' => 'prioritás: :from → :to',
        'title' => 'új cím: :to (korábban: :from)',
        'comment' => 'új hozzászólás: „:text”',
        'internal_comment' => 'új belső hozzászólás: „:text”',
        'none' => 'nincs',
        'more' => '…és még :count további változás.',
        'open_task' => 'Feladat megnyitása',
        'open_project' => 'Projekt megnyitása',
        'footer' => 'Rövid időn belüli több változásról egy összefoglaló levelet küldünk.',
    ],
];
