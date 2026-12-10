<?php

declare(strict_types=1);

return [
    'unused_media' => [
        'label' => 'Medios sin uso',
        'title' => '{1} 1 archivo de la biblioteca de medios está sin uso|[2,*] :count archivos de la biblioteca de medios están sin uso',
        'reason' => 'Ninguna página, borrador o página en la papelera ha usado estos archivos en :days días. Revísalos en Medios con el filtro Sin uso y elimina los que el sitio ya no necesita.',
        'evidence' => [
            'files' => 'Archivos sin uso',
            'megabytes' => 'Tamaño en MB',
        ],
    ],
];
