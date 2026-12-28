<?php

declare(strict_types=1);

return [
    'created' => 'A keret létrejött.',
    'updated' => 'A keret mentve.',
    'deleted' => 'A keret törölve. A projektek és a rögzített idők megmaradtak.',
    'project_taken' => 'A projekt nem található, vagy már egy másik kerethez tartozik.',
    'warning' => 'A havi keret :percent%-a elfogyott (:used / :total óra).',
    'exceeded' => 'A havi keret elfogyott: :used / :total óra (:percent%).',
    'mail' => [
        'subject_warning' => 'Hamarosan elfogy a keret: :name',
        'subject_exceeded' => 'Elfogyott a havi keret: :name',
        'intro' => 'Karbantartási keret: :name',
        'action' => 'Részletek megnyitása',
    ],
];
