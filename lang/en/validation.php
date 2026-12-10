<?php

declare(strict_types=1);

return [
    'page' => 'The page does not exist.',
    'type' => 'Files of type [:type] are not allowed here. Allowed: :types.',
    'not_media' => 'This is not an image, a video or an audio file.',
    'content' => "The file's content is a type that is not allowed, such as a web page.",
    'too_large' => 'The file is larger than this field allows.',
    'field' => 'Template [:template] has no images or files field [:field].',
    'source' => 'Give a url, or base64 content with a filename.',
    'pixels' => 'The image is too large to process (:width × :height).',
    'unreadable' => 'This is not an image Lynx can read.',
    'too_small' => 'The image is smaller than this field allows (:width × :height).',
    'download' => [
        'failed' => 'The file at [:url] could not be downloaded.',
        'scheme' => 'Only http and https URLs can be downloaded, not [:url].',
        'private' => 'The file at [:url] is not on a public web server, so it cannot be downloaded.',
        'status' => 'The file at [:url] could not be downloaded (HTTP :status).',
    ],
    'never' => 'Files of type [:types] can run code on your site, so a field can never allow them.',
    'max_files' => 'Only one file is allowed.|At most :count files are allowed.',
    'stored_name' => 'Each file needs its stored name, such as "42/photo.jpg" (media.store returns it).',
    'other_page' => 'This file belongs to another page. Upload it to this page with media.store.',
    'stored_type' => 'The field does not allow files of this type.',
    'missing_file' => 'This file is not stored. Upload it again with media.store.',
    'not_image' => 'This file is not an image.',
    'tag' => 'Tag [:tag] is not one of: :tags.',
    'language' => 'There is no language [:language] on this site.',
    'reserved_field' => 'Field [:field] has the name of a value every file keeps. Choose another field.',
    'library' => [
        'folder' => 'The library folder does not exist.',
        'file' => 'The library has no such file.',
        'page_file' => 'This file belongs to a page. Change its details on that page. Here you can only move it to another folder.',
        'used' => 'The file is used on these pages: :pages. Deleting it leaves them without it. Confirm with confirm_used.',
        'used_hidden' => 'The file is used on pages you cannot view.',
        'folder_name' => 'A folder named [:name] already exists here.',
        'folder_cycle' => 'A folder cannot go inside itself or one of its folders.',
        'folder_not_empty' => 'Move or delete the folder\'s files and folders first.',
    ],
];
