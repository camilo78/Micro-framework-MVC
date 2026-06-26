<?php

declare(strict_types=1);

use Core\Env;

/**
 * Configuración general de la aplicación. Los valores sensibles vienen
 * del .env; este archivo solo los expone de forma estructurada para
 * cuando otros módulos necesiten leerlos.
 */
return [
    'env'   => Env::get('APP_ENV', 'local'),
    'debug' => strtolower((string) Env::get('APP_DEBUG', 'false')) === 'true',

    'db' => [
        'host'     => Env::get('DB_HOST', '127.0.0.1'),
        'port'     => Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_DATABASE', ''),
        'charset'  => Env::get('DB_CHARSET', 'utf8mb4'),
    ],
];
