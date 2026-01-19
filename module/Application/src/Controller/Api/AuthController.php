<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\AuthService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;

class AuthController extends AbstractRestfulController
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * POST /api/auth/login
     * Iniciar sesión
     */
    public function loginAction()
    {
        if ($this->request->isPost()) {
            $data = json_decode($this->request->getContent(), true);

            if (!$data || !isset($data['username']) || !isset($data['password'])) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Username y password son requeridos'
                ]);
            }

            $resultado = $this->authService->login($data['username'], $data['password']);

            if (!$resultado['success']) {
                $this->response->setStatusCode(401);
            }

            return new JsonModel($resultado);
        }

        $this->response->setStatusCode(405);
        return new JsonModel([
            'success' => false,
            'message' => 'Método no permitido'
        ]);
    }

    /**
     * POST /api/auth/logout
     * Cerrar sesión
     */
    public function logoutAction()
    {
        if ($this->request->isPost()) {
            $resultado = $this->authService->logout();
            return new JsonModel($resultado);
        }

        $this->response->setStatusCode(405);
        return new JsonModel([
            'success' => false,
            'message' => 'Método no permitido'
        ]);
    }

    /**
     * GET /api/auth/me
     * Obtener usuario actual
     */
    public function meAction()
    {
        if (!$this->authService->isAuthenticated()) {
            $this->response->setStatusCode(401);
            return new JsonModel([
                'success' => false,
                'message' => 'No autenticado'
            ]);
        }

        $userData = $this->authService->getCurrentUserData();

        return new JsonModel([
            'success' => true,
            'data' => $userData
        ]);
    }
}
