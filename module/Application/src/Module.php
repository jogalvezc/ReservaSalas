<?php

declare(strict_types=1);

namespace Application;

use Application\Service\AuthService;
use Laminas\Db\Adapter\Adapter;
use Laminas\EventManager\EventManagerInterface;
use Laminas\Mvc\MvcEvent;
use Laminas\View\Model\ViewModel;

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
                    $usuarioDao = $container->get(Model\Dao\UsuarioDao::class);
                    return new Service\AuthService($usuarioDao);
                },
            ],
        ];
    }

    /**
     * Método para adjuntar listeners al evento MvcEvent
     */
    public function onBootstrap(MvcEvent $e): void
    {
        $eventManager = $e->getApplication()->getEventManager();
        $eventManager->attach(MvcEvent::EVENT_RENDER, [$this, 'onRender'], 100);
    }

    /**
     * Listener para el evento de renderizado
     */
    public function onRender(MvcEvent $e): void
    {
        $application = $e->getApplication();
        $serviceManager = $application->getServiceManager();
        $authService = $serviceManager->get(AuthService::class);

        // Obtener el layout y pasarle los datos del usuario
        $viewModel = $application->getMvcEvent()->getViewModel();

        $viewModel->isLoggedIn = $authService->isAuthenticated();

        if ($authService->isAuthenticated()) {
            $userData = $authService->getCurrentUserData();
            $viewModel->userName = $userData['username'] ?? 'Usuario';
            $viewModel->userRole = $userData['rol'] ?? 'Sin Rol';
        } else {
            $viewModel->userName = 'Invitado';
            $viewModel->userRole = 'Sin Rol';
        }
    }
}