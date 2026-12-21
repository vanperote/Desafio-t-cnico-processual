<?php

/**
 * Mapa de módulos JS/CSS (AssetMapper). Não há etapa de build, nem Node, nem framework JS:
 * "php bin/console importmap:install" baixa os pacotes de terceiros para assets/vendor/.
 */
return [
    'app' => [
        'path' => './assets/app.js',
        'entrypoint' => true,
    ],
    'bootstrap' => [
        'version' => '5.3.9',
    ],
    '@popperjs/core' => [
        'version' => '2.11.8',
    ],
    'bootstrap/dist/css/bootstrap.min.css' => [
        'version' => '5.3.9',
        'type' => 'css',
    ],
];
