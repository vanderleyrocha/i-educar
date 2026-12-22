<?php

/*
 * Só o que muda em relação à configuração padrão do Livewire 4; o restante vem
 * do pacote (vendor/livewire/livewire/config/livewire.php).
 */

return [

    /*
     * Componentes Livewire ficam em classe, em app/Livewire, onde PHPStan,
     * Rector e os testes de arquitetura já analisam. resources/views/components
     * fica só para os componentes Blade do design system (<x-ui.*>).
     */
    'component_locations' => [
        resource_path('views/livewire'),
    ],

    'make_command' => [
        'type' => 'class',
        'emoji' => false,
        'with' => [
            'js' => false,
            'css' => false,
            'test' => true,
        ],
    ],

    /*
     * O JavaScript do Livewire (com o Alpine) é empacotado pelo Vite em
     * resources/js/app.js, para registrar os comportamentos do design system
     * antes de o Alpine iniciar. Por isso o Livewire não injeta o próprio script.
     */
    'inject_assets' => false,

];
