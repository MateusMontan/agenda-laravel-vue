<?php

// As telas ficam em resources/js/pages, em minúsculas. O padrão do Inertia é "js/Pages",
// que o Linux trata como outra pasta, e os testes não encontrariam os componentes.

return [

    'page_paths' => [resource_path('js/pages')],

    'testing' => [
        'ensure_pages_exist' => true,
        'page_paths' => [resource_path('js/pages')],
        'page_extensions' => ['js', 'jsx', 'svelte', 'ts', 'tsx', 'vue'],
    ],

];
