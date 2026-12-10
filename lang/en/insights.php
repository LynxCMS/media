<?php

declare(strict_types=1);

return [
    'unused_media' => [
        'label' => 'Unused media',
        'title' => '{1} 1 file in the media library is unused|[2,*] :count files in the media library are unused',
        'reason' => 'No page, draft or page in the trash has used these files for :days days. Review them in Media with the Unused filter, and delete the ones the site no longer needs.',
        'evidence' => [
            'files' => 'Unused files',
            'megabytes' => 'Size in MB',
        ],
    ],
];
