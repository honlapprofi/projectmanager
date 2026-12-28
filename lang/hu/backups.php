<?php

declare(strict_types=1);

return [
    'created' => 'Az adatbázis-mentés elkészült.',
    'deleted' => 'A mentés törölve.',
    'failed' => 'A mentés nem sikerült: :error',
    'drive' => [
        'saved' => 'A Google adatok mentve. Most már csatlakoztathatod a fiókot.',
        'connected' => 'A Google Drive csatlakoztatva. Az első feltöltés óránként, magától indul, vagy indítsd el most.',
        'disconnected' => 'A Google Drive leválasztva. A már feltöltött fájlok ott maradnak.',
        'denied' => 'A Google hozzáférést nem engedélyezted.',
        'synced' => 'Feltöltve :uploaded fájl, minden mentés naprakész.',
        'partial' => 'Feltöltve :uploaded fájl, hátra van még :remaining. A többi óránként, magától megy fel.',
        'failed' => 'A feltöltés nem sikerült: :error',
        'busy' => 'Már fut egy feltöltés, várd meg a végét.',
        'expired' => 'A Google hozzáférés lejárt vagy visszavonták. Csatlakoztasd újra a fiókot.',
        'scope_missing' => 'A Drive hozzáférés nem lett bejelölve a Google oldalán. Próbáld újra, és engedélyezd.',
        'token_missing' => 'A Google nem adott tartós hozzáférést. Próbáld újra a csatlakoztatást.',
        'api_error' => 'A Google Drive hibát jelzett (:status): :message',
        'client_id_format' => 'A kliensazonosító vége .apps.googleusercontent.com legyen.',
    ],
];
