<?php

declare(strict_types=1);

namespace Application;

use Laminas\Router\Http\Literal;
use Laminas\Router\Http\Segment;
use Laminas\ServiceManager\Factory\InvokableFactory;
use Application\Controller\TestDbController;
use Application\Controller\IndexController;
use Application\Controller\UsuarioController;

return [
    'router' => [
        'routes' => [
            'home' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/',
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action'     => 'index',
                    ],
                ],
            ],
            'application' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/application[/:action]',
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action'     => 'index',
                    ],
                ],
            ],
            'login' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/login',
                    'defaults' => [
                        'controller' => Controller\IndexController::class,
                        'action'     => 'login',
                    ],
                ],
            ],
            'api-auth' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/api/auth/:action',
                    'defaults' => [
                        'controller' => Controller\Api\AuthController::class,
                    ],
                    'constraints' => [
                        'action' => '(login|logout|me)',
                    ],
                ],
            ],
            'test-db' => [
                'type'    => Literal::class,
                'options' => [
                    'route'    => '/test-db',
                    'defaults' => [
                        'controller' => TestDbController::class,
                        'action'     => 'index',
                    ],
                ],
            ],
            'api-reservas' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/api/reservas[/:id]',
                    'constraints' => [
                        'id' => '[0-9]+',
                    ],
                    'defaults' => [
                        'controller' => Controller\Api\ReservaController::class,
                    ],
                ],
                'may_terminate' => true,
            ],
            'api-salas' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/api/salas[/:id]',
                    'defaults' => [
                        'controller' => Controller\Api\SalaController::class,
                    ],
                ],
                'may_terminate' => true,
            ],
            'api-usuarios' => [
                'type'    => Segment::class,
                'options' => [
                    'route'    => '/api/usuarios[/:id]',
                    'defaults' => [
                        'controller' => Controller\Api\UsuarioController::class,
                    ],
                ],
                'may_terminate' => true,
                'child_routes' => [
                    'cambiar-password' => [
                        'type'    => Segment::class,
                        'options' => [
                            'route'    => '/cambiar-password',
                            'defaults' => [
                                'action' => 'cambiarpassword',
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'controllers' => [
        'factories' => [
            Controller\IndexController::class => function($container) {
                return new Controller\IndexController(
                    $container->get(Service\AuthService::class)
                );
            },
            'Application\\Controller\\Api\\ReservaViewController' => InvokableFactory::class,
            Controller\Api\AuthController::class => function($container) {
                return new Controller\Api\AuthController(
                    $container->get(Service\AuthService::class)
                );
            },
            TestDbController::class => function ($container) {
                return new TestDbController(
                    $container->get(\Laminas\Db\Adapter\Adapter::class)
                );
            },
            Controller\Api\UsuarioController::class => function($container) {
                return new Controller\Api\UsuarioController(
                    $container->get(Service\UsuarioService::class)
                );
            },
            Controller\Api\SalaController::class => function($container) {
                return new Controller\Api\SalaController(
                    $container->get(Service\SalaService::class),
                    $container->get(Service\AuthService::class)
                );
            },
            Controller\Api\ReservaController::class => function($container) {
                return new Controller\Api\ReservaController(
                    $container->get(Service\ReservaService::class),
                    $container->get(Service\AuthService::class)
                );
            },

        ],
    ],
    'service_manager' => [
        'factories' => [
            Service\AuthService::class => function($container) {
                return new Service\AuthService(
                    $container->get(Model\Dao\UsuarioDao::class)
                );
            },
        ],
    ],
    'view_manager' => [
        'display_not_found_reason' => true,
        'display_exceptions'       => true,
        'doctype'                  => 'HTML5',
        'not_found_template'       => 'error/404',
        'exception_template'       => 'error/index',
        'template_map' => [
            'layout/layout'           => __DIR__ . '/../view/layout/layout.phtml',
            'application/index/index' => __DIR__ . '/../view/application/index/index.phtml',
            'application/index/login' => __DIR__ . '/../view/application/auth/login.phtml',
            'error/404'               => __DIR__ . '/../view/error/404.phtml',
            'error/index'             => __DIR__ . '/../view/error/index.phtml',
        ],
        'template_path_stack' => [
            __DIR__ . '/../view',
        ],
        'strategies' => [
            'ViewJsonStrategy',
        ],
    ],
    'http_error_strategies' => [
        'attach_pre_routing' => true,
    ],
];
