<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\SalaService;
use Application\Service\AuthService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;

class SalaController extends AbstractRestfulController
{
    private SalaService $salaService;
    private AuthService $authService;

    public function __construct(SalaService $salaService, AuthService $authService)
    {
        $this->salaService = $salaService;
        $this->authService = $authService;
    }

    public function getList()
    {
        try {
            // Verificar autenticación
            if (!$this->authService->isAuthenticated()) {
                $this->response->setStatusCode(401);
                return new JsonModel([
                    'success' => false,
                    'message' => 'No autenticado'
                ]);
            }

            $salas = $this->salaService->getAllSalas();
            return new JsonModel([
                'success' => true,
                'data' => $salas,
                'total' => count($salas)
            ]);
        } catch (\Exception $e) {
            return new JsonModel([
                'success' => false,
                'message' => 'Error al obtener salas: ' . $e->getMessage()
            ]);
        }
    }

    public function get($id)
    {
        try {
            // Verificar autenticación
            if (!$this->authService->isAuthenticated()) {
                $this->response->setStatusCode(401);
                return new JsonModel([
                    'success' => false,
                    'message' => 'No autenticado'
                ]);
            }

            if (!is_numeric($id)) {
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }
            $sala = $this->salaService->getSalaById((int) $id);
            if (!$sala) {
                $this->response->setStatusCode(404);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Sala no encontrada'
                ]);
            }
            return new JsonModel([
                'success' => true,
                'data' => $sala
            ]);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al obtener sala: ' . $e->getMessage()
            ]);
        }
    }

    public function create($data)
    {
        try {
            // Verificar autenticación y permisos de administrador
            if (!$this->authService->isAuthenticated()) {
                $this->response->setStatusCode(401);
                return new JsonModel([
                    'success' => false,
                    'message' => 'No autenticado'
                ]);
            }

            if (!$this->authService->isAdmin()) {
                $this->response->setStatusCode(403);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Acceso denegado. Requiere permisos de administrador.'
                ]);
            }

            $data = json_decode($this->getRequest()->getContent(), true);

            if (!$data) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Datos inválidos o vacíos'
                ]);
            }

            $resultado = $this->salaService->createSala($data);

            if (!$resultado['success']) {
                $this->response->setStatusCode(400);
            } else {
                $this->response->setStatusCode(201);
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al crear sala: ' . $e->getMessage()
            ]);
        }
    }

    public function update($id, $data)
    {
        try {
            // Verificar autenticación y permisos de administrador
            if (!$this->authService->isAuthenticated()) {
                $this->response->setStatusCode(401);
                return new JsonModel([
                    'success' => false,
                    'message' => 'No autenticado'
                ]);
            }

            if (!$this->authService->isAdmin()) {
                $this->response->setStatusCode(403);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Acceso denegado. Requiere permisos de administrador.'
                ]);
            }

            if (!is_numeric($id)) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }

            $data = json_decode($this->getRequest()->getContent(), true);

            if (!$data) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Datos inválidos o vacíos'
                ]);
            }

            $resultado = $this->salaService->updateSala((int) $id, $data);

            if (!$resultado['success']) {
                $statusCode = ($resultado['message'] === 'Sala no encontrada') ? 404 : 400;
                $this->response->setStatusCode($statusCode);
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al actualizar sala: ' . $e->getMessage()
            ]);
        }
    }

    public function delete($id)
    {
        try {
            // Verificar autenticación y permisos de administrador
            if (!$this->authService->isAuthenticated()) {
                $this->response->setStatusCode(401);
                return new JsonModel([
                    'success' => false,
                    'message' => 'No autenticado'
                ]);
            }

            if (!$this->authService->isAdmin()) {
                $this->response->setStatusCode(403);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Acceso denegado. Requiere permisos de administrador.'
                ]);
            }

            if (!is_numeric($id)) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }

            $resultado = $this->salaService->deleteSala((int) $id);

            if (!$resultado['success']) {
                $statusCode = ($resultado['message'] === 'Sala no encontrada') ? 404 : 400;
                $this->response->setStatusCode($statusCode);
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al eliminar sala: ' . $e->getMessage()
            ]);
        }
    }

}