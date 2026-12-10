<?php

declare(strict_types=1);

use LynxCms\Media\Library\LibraryTypes;

return [

    /*
    | The Laravel disk that holds media files. Files of a page live in {root}/{page id}/; drafts
    | share their page's folder. Use a public disk (run php artisan storage:link) or a CDN disk.
    */
    'disk' => env('LYNX_MEDIA_DISK', 'public'),

    /*
    | The disk for files of private fields (a files or images field with "private" on, ADR-0077):
    | never public, served through /lynx-media/{page}/{file}, which asks the page's own questions.
    */
    'private_disk' => env('LYNX_MEDIA_PRIVATE_DISK', 'local'),

    'root' => 'lynx',

    /*
    | media.store can download a file from a URL (the admin, MCP clients and the agent use it).
    | Only http and https on their default ports, from hosts that resolve to public addresses.
    | allowed_hosts lifts those checks for hosts you trust, such as your own asset server.
    */
    /*
    | On a developer's machine: the https address of production's media folder, such as
    | https://www.example.com/storage/lynx or your CDN's. Files the content came without are then
    | downloaded from it when a page needs them (ADR-0082). Ignored in production.
    */
    'remote' => [
        'url' => env('LYNX_MEDIA_REMOTE'),
        'max_kb' => 51200,
    ],

    'downloads' => [
        'enabled' => (bool) env('LYNX_MEDIA_URL_DOWNLOADS', true),
        'allowed_hosts' => [],
    ],

    /*
    | JPEG and WebP quality of variations, 1 to 100.
    */
    'quality' => (int) env('LYNX_MEDIA_QUALITY', 82),

    /*
    | Image sizes made by queued jobs instead of during the page's render (one job per size): a
    | page shows the nearest image that exists until its size is made, and stays out of the page
    | cache until then. Needs a queue worker; off, sizes are made as the page first prints them.
    */
    'queue_sizes' => (bool) env('LYNX_MEDIA_QUEUE_SIZES', false),

    /*
    | Named sizes for $image->preset('card'): [width, height] (0 keeps the aspect ratio).
    */
    'presets' => [
        'thumb' => [320, 320],
        'card' => [800, 600],
        'hero' => [1920, 1080],
    ],

    /*
    | Uploaded files no value, draft or revision refers to are deleted by lynx:media:prune (run
    | daily by the scheduler) once older than this many hours.
    */
    'prune_after_hours' => 24,

    /*
    | The media library holds images, video and audio (ADR-0166). Images uploaded to it follow an
    | images field's defaults; video and audio need an extension listed in extensions (space
    | separated). Documents and types a browser runs, such as html or svg, are never taken.
    | max_kb is the largest file accepted; raise it for video.
    */
    'library' => [
        'max_kb' => (int) env('LYNX_MEDIA_LIBRARY_MAX_KB', 10240),
        'extensions' => env('LYNX_MEDIA_LIBRARY_EXTENSIONS', LibraryTypes::DEFAULT_EXTENSIONS),
    ],
];
