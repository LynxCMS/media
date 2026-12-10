<?php

declare(strict_types=1);

return [
    'page' => 'A página não existe.',
    'type' => 'Os ficheiros do tipo [:type] não são permitidos aqui. Permitidos: :types.',
    'not_media' => 'Este ficheiro não é uma imagem, um vídeo nem um áudio.',
    'content' => 'O conteúdo do ficheiro é de um tipo não permitido, como uma página web.',
    'too_large' => 'O ficheiro é maior do que este campo permite.',
    'field' => 'O modelo [:template] não tem um campo de imagens ou ficheiros [:field].',
    'source' => 'Indique um url, ou conteúdo em base64 com um nome de ficheiro (filename).',
    'pixels' => 'A imagem é demasiado grande para processar (:width × :height).',
    'unreadable' => 'Isto não é uma imagem que o Lynx consiga ler.',
    'too_small' => 'A imagem é mais pequena do que este campo permite (:width × :height).',
    'download' => [
        'failed' => 'Não foi possível transferir o ficheiro em [:url].',
        'scheme' => 'Só é possível transferir URLs http e https; [:url] não.',
        'private' => 'O ficheiro em [:url] não está num servidor web público, por isso não pode ser transferido.',
        'status' => 'Não foi possível transferir o ficheiro em [:url] (HTTP :status).',
    ],
    'never' => 'Os ficheiros do tipo [:types] podem executar código no seu site, por isso um campo nunca os pode permitir.',
    'max_files' => 'Só é permitido um ficheiro.|São permitidos no máximo :count ficheiros.',
    'stored_name' => 'Cada ficheiro precisa do nome com que foi guardado, como "42/photo.jpg" (media.store devolve-o).',
    'other_page' => 'Este ficheiro pertence a outra página. Carregue-o nesta página com media.store.',
    'stored_type' => 'O campo não permite ficheiros deste tipo.',
    'missing_file' => 'Este ficheiro não está guardado. Carregue-o de novo com media.store.',
    'not_image' => 'Este ficheiro não é uma imagem.',
    'tag' => 'A etiqueta [:tag] não é uma destas: :tags.',
    'language' => 'Este site não tem a língua [:language].',
    'reserved_field' => 'O campo [:field] tem o nome de um valor que todos os ficheiros guardam. Escolha outro campo.',
    'library' => [
        'folder' => 'A pasta da biblioteca não existe.',
        'file' => 'A biblioteca não tem esse ficheiro.',
        'page_file' => 'Este ficheiro pertence a uma página. Altere os detalhes nessa página. Aqui só o pode mudar de pasta.',
        'used' => 'O ficheiro é usado nestas páginas: :pages. Eliminá-lo deixa-as sem ele. Confirme com confirm_used.',
        'used_hidden' => 'O ficheiro é usado em páginas que não pode ver.',
        'folder_name' => 'Já existe aqui uma pasta com o nome [:name].',
        'folder_cycle' => 'Uma pasta não pode ficar dentro de si própria nem de uma das suas pastas.',
        'folder_not_empty' => 'Mova ou elimine primeiro os ficheiros e as pastas desta pasta.',
    ],
];
