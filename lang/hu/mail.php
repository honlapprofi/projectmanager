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
];
