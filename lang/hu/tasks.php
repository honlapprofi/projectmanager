<?php

declare(strict_types=1);

return [
    'created' => 'A feladat létrejött.',
    'updated' => 'A feladat mentve.',
    'deleted' => 'A feladat törölve.',
    'approval' => [
        'state' => [
            'requested' => 'Jóváhagyásra vár',
            'approved' => 'Ügyfél elfogadta',
            'changes_requested' => 'Ügyfél javítást kért',
        ],
        'requested' => 'Jóváhagyást kértél az ügyféltől.',
        'cancelled' => 'A jóváhagyás kérése visszavonva.',
        'approved' => 'Köszönjük, a feladatot elfogadtad.',
        'changes_sent' => 'A javításkérésedet elküldtük.',
        'already_decided' => 'Erről a feladatról már döntöttek.',
        'reason' => 'mit kell javítani',
        'changes_comment' => "Javítást kérek:\n:reason",
    ],
    'recurrence' => [
        'daily' => 'Naponta',
        'weekly' => 'Hetente',
        'monthly' => 'Havonta',
        'yearly' => 'Évente',
    ],
    'priority' => [
        'low' => 'Alacsony',
        'normal' => 'Normál',
        'high' => 'Magas',
        'urgent' => 'Sürgős',
    ],
    'dependencies' => [
        'invalid' => 'Csak ugyanannak a projektnek egy másik főfeladata választható.',
        'cycle' => 'Ez körbeérne: a választott feladat már erre a feladatra vár.',
    ],
];
