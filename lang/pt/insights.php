<?php

declare(strict_types=1);

return [
    'unused_media' => [
        'label' => 'Multimédia sem uso',
        'title' => '{1} 1 ficheiro da biblioteca multimédia está sem uso|[2,*] :count ficheiros da biblioteca multimédia estão sem uso',
        'reason' => 'Nenhuma página, rascunho ou página no lixo usou estes ficheiros há :days dias. Reveja-os em Multimédia com o filtro Sem uso e elimine os de que o site já não precisa.',
        'evidence' => [
            'files' => 'Ficheiros sem uso',
            'megabytes' => 'Tamanho em MB',
        ],
    ],
];
