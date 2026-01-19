<?php

declare(strict_types=1);

namespace Application;

use Laminas\Db\Adapter\Adapter;

class Module
{
    public function getConfig(): array
    {
        return include __DIR__ . '/../config/module.config.php';
    }

    /**
     * Registra servicios en el Service Manager
     */
    public function getServiceConfig(): array
    {
        return [
            'factories' => [
                // ===================================
                // DAOs (Data Access Objects)
                // ===================================
                Model\Dao\UsuarioDao::class => function ($container) {
                    $adapter = $container->get(Adapter::class);
                    return new Model\Dao\UsuarioDao($adapter);
                },

                Model\Dao\SalaDao::class => function($container) {
                    $dbAdapter = $container->get(Adapter::class);
                    return new Model\Dao\SalaDao($dbAdapter);
                },
                
                Model\Dao\ReservaDao::class => function ($container) {
                    $adapter = $container->get(Adapter::class);
                    return new Model\Dao\ReservaDao($adapter);
                },

                // ===================================
                // SERVICES (Lógica de Negocio)
                // ===================================
                Service\UsuarioService::class => function ($container) {
                    $usuarioDao = $container->get(Model\Dao\UsuarioDao::class);
                    return new Service\UsuarioService($usuarioDao);
                },

                Service\SalaService::class => function($container) {
                    $salaDao = $container->get(Model\Dao\SalaDao::class);
                    return new Service\SalaService($salaDao);
                },
                
                Service\ReservaService::class => function ($container) {
                    $reservaDao = $container->get(Model\Dao\ReservaDao::class);
                    $salaDao = $container->get(Model\Dao\SalaDao::class);
                    $usuarioDao = $container->get(Model\Dao\UsuarioDao::class);
                    return new Service\ReservaService($reservaDao, $salaDao, $usuarioDao);
                },
                
                Service\AuthService::class => function ($container) {
                    $usuarioService = $container->get(Service\UsuarioService::class);
                    return new Service\AuthService($usuarioService);
                },
            ],
        ];
    }
}