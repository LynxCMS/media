<?php

declare(strict_types=1);

return [
    'page' => 'La página no existe.',
    'type' => 'Los archivos de tipo [:type] no se permiten aquí. Permitidos: :types.',
    'not_media' => 'Este archivo no es una imagen, un vídeo ni un audio.',
    'content' => 'El contenido del archivo es de un tipo no permitido, como una página web.',
    'too_large' => 'El archivo es más grande de lo que permite este campo.',
    'field' => 'La plantilla [:template] no tiene un campo de imágenes o archivos [:field].',
    'source' => 'Indica una url, o contenido en base64 con un nombre de archivo (filename).',
    'pixels' => 'La imagen es demasiado grande para procesarla (:width × :height).',
    'unreadable' => 'Esto no es una imagen que Lynx pueda leer.',
    'too_small' => 'La imagen es más pequeña de lo que permite este campo (:width × :height).',
    'download' => [
        'failed' => 'No se pudo descargar el archivo en [:url].',
        'scheme' => 'Solo se pueden descargar URL http y https; [:url] no.',
        'private' => 'El archivo en [:url] no está en un servidor web público, así que no se puede descargar.',
        'status' => 'No se pudo descargar el archivo en [:url] (HTTP :status).',
    ],
    'never' => 'Los archivos de tipo [:types] pueden ejecutar código en tu sitio, así que un campo nunca puede permitirlos.',
    'max_files' => 'Solo se permite un archivo.|Se permiten como máximo :count archivos.',
    'stored_name' => 'Cada archivo necesita el nombre con el que se guardó, como "42/photo.jpg" (media.store lo devuelve).',
    'other_page' => 'Este archivo pertenece a otra página. Súbalo a esta página con media.store.',
    'stored_type' => 'El campo no permite archivos de este tipo.',
    'missing_file' => 'Este archivo no está guardado. Súbalo de nuevo con media.store.',
    'not_image' => 'Este archivo no es una imagen.',
    'tag' => 'La etiqueta [:tag] no es una de estas: :tags.',
    'language' => 'Este sitio no tiene el idioma [:language].',
    'reserved_field' => 'El campo [:field] tiene el nombre de un valor que todos los archivos guardan. Elija otro campo.',
    'library' => [
        'folder' => 'La carpeta de la biblioteca no existe.',
        'file' => 'La biblioteca no tiene ese archivo.',
        'page_file' => 'Este archivo pertenece a una página. Cambia sus detalles en esa página. Aquí solo puedes moverlo a otra carpeta.',
        'used' => 'El archivo se usa en estas páginas: :pages. Eliminarlo las deja sin él. Confirma con confirm_used.',
        'used_hidden' => 'El archivo se usa en páginas que no puedes ver.',
        'folder_name' => 'Ya existe aquí una carpeta llamada [:name].',
        'folder_cycle' => 'Una carpeta no puede ir dentro de sí misma ni de una de sus carpetas.',
        'folder_not_empty' => 'Mueve o elimina primero los archivos y las carpetas de esta carpeta.',
    ],
];
