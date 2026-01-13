<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\UsuarioService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;

/**
 * Controlador API REST para Usuarios
 * Maneja peticiones HTTP y retorna JSON
 */
class UsuarioController extends AbstractRestfulController
{
    private UsuarioService $usuarioService;

    public function __construct(UsuarioService $usuarioService)
    {
        $this->usuarioService = $usuarioService;
    }

    // ============================================
    // MÉTODOS REST
    // ============================================

    /**
     * GET /api/usuarios
     * Obtener todos los usuarios
     */
    public function getList()
    {
        try {
            $usuarios = $this->usuarioService->getAllUsuarios();

            return new JsonModel([
                'success' => true,
                'data' => $usuarios,
                'total' => count($usuarios)
            ]);
        } catch (\Exception $e) {
            return new JsonModel([
                'success' => false,
                'message' => 'Error al obtener usuarios: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * GET /api/usuarios/:id
     * Obtener un usuario por ID
     */
    public function get($id)
    {
        try {
            if (!is_numeric($id)) {
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }

            $usuario = $this->usuarioService->getUsuarioById((int) $id);

            if (!$usuario) {
                $this->response->setStatusCode(404);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ]);
            }

            return new JsonModel([
                'success' => true,
                'data' => $usuario
            ]);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al obtener usuario: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * POST /api/usuarios
     * Crear un nuevo usuario
     */
    public function create($data)
    {
        try {
            // Obtener datos del body JSON
            $data = json_decode($this->getRequest()->getContent(), true);

            if (!$data) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Datos inválidos o vacíos'
                ]);
            }

            $resultado = $this->usuarioService->createUsuario($data);

            if (!$resultado['success']) {
                $this->response->setStatusCode(400);
            } else {
                $this->response->setStatusCode(201); // Created
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al crear usuario: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * PUT /api/usuarios/:id
     * Actualizar un usuario
     */
    public function update($id, $data)
    {
        try {
            if (!is_numeric($id)) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }

            // Obtener datos del body JSON
            $data = json_decode($this->getRequest()->getContent(), true);

            if (!$data) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Datos inválidos o vacíos'
                ]);
            }

            $resultado = $this->usuarioService->updateUsuario((int) $id, $data);

            if (!$resultado['success']) {
                $statusCode = ($resultado['message'] === 'Usuario no encontrado') ? 404 : 400;
                $this->response->setStatusCode($statusCode);
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al actualizar usuario: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * DELETE /api/usuarios/:id
     * Eliminar un usuario (soft delete)
     */
    public function delete($id)
    {
        try {
            if (!is_numeric($id)) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }

            $resultado = $this->usuarioService->deleteUsuario((int) $id);

            if (!$resultado['success']) {
                $statusCode = ($resultado['message'] === 'Usuario no encontrado') ? 404 : 400;
                $this->response->setStatusCode($statusCode);
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al eliminar usuario: ' . $e->getMessage()
            ]);
        }
    }

    // ============================================
    // ACCIONES PERSONALIZADAS
    // ============================================

    /**
     * POST /api/usuarios/:id/cambiar-password
     * Cambiar contraseña de un usuario
     */
    public function cambiarPasswordAction()
    {
        try {
            $id = (int) $this->params()->fromRoute('id');
            $data = json_decode($this->getRequest()->getContent(), true);

            if (!$data || !isset($data['old_password']) || !isset($data['new_password'])) {
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Se requieren old_password y new_password'
                ]);
            }

            $resultado = $this->usuarioService->changePassword(
                $id,
                $data['old_password'],
                $data['new_password']
            );

            if (!$resultado['success']) {
                $this->response->setStatusCode(400);
            }

            return new JsonModel($resultado);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al cambiar contraseña: ' . $e->getMessage()
            ]);
        }
    }

    /**
     * OPTIONS /api/usuarios (CORS preflight)
     */
    public function options()
    {
        $this->response->getHeaders()
            ->addHeaderLine('Access-Control-Allow-Origin', '*')
            ->addHeaderLine('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->addHeaderLine('Access-Control-Allow-Headers', 'Content-Type, Authorization');

        return $this->response;
    }
}