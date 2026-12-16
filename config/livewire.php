<?php

// Só o que difere do padrão do Livewire (vendor/livewire/livewire/config/livewire.php). A chave inteira
// é repetida porque o Livewire junta a configuração só no primeiro nível.
return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        // Só a barreira de transporte: anexos .zip de até 30 MB (App\Models\Anexo::MAXIMO_KB_ZIP; documentos
        // até 20 MB), com folga até o upload_max_filesize de 35M para que o limite de cada tipo seja conferido
        // pelo Anexo, com a mensagem certa. O padrão do Livewire é 12 MB. O PHP também precisa aceitar o
        // tamanho (upload_max_filesize/post_max_size, ver docs/deploy.md).
        'rules' => ['required', 'file', 'max:35840'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
