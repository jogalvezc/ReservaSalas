<?php

declare(strict_types=1);

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Adapter\AdapterServiceFactory;

return [
    'db' => [
        'driver'   => 'Pdo_Mysql',
        'host'     => 'localhost',           
        'port'     => '3306',
        'database' => 'reserva_salas',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',

        'driver_options' => [
            \PDO::MYSQL_ATTR_INIT_COMMAND =>
                'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
        ],
    ],

    'service_manager' => [
        'factories' => [
            Adapter::class => AdapterServiceFactory::class,
        ],
    ],
];
