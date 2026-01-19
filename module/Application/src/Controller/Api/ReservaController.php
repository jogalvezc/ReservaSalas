<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\ReservaService;
use Application\Service\AuthService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;


class ReservaController extends AbstractRestfulController
{
    private ReservaService $reservaService;
    private AuthService $authService;

    public function __construct(ReservaService $reservaService, AuthService $authService)
    {
        $this->reservaService = $reservaService;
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

            $reservas = $this->reservaService->getAllReservas();
            return new JsonModel([
                'success' => true,
                'data' => $reservas,
                'total' => count($reservas)
            ]);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al obtener reservas: ' . $e->getMessage()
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
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'ID inválido'
                ]);
            }

            $reserva = $this->reservaService->getReservaById((int) $id);

            if (!$reserva) {
                $this->response->setStatusCode(404);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Reserva no encontrada'
                ]);
            }

            return new JsonModel([
                'success' => true,
                'data' => $reserva
            ]);
        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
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

            error_log("=== INICIO CREATE RESERVA ===");

            $data = json_decode($this->getRequest()->getContent(), true);
            error_log("Datos recibidos: " . json_encode($data));

            if (!$data || !is_array($data)) {
                error_log("ERROR: Datos inválidos");
                $this->response->setStatusCode(400);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Datos inválidos o vacíos'
                ]);
            }

            error_log("Llamando a createReserva service...");
            $resultado = $this->reservaService->createReserva($data);
            error_log("Resultado: " . json_encode($resultado));

            if (!$resultado['success']) {
                $this->response->setStatusCode(400);
            } else {
                $this->response->setStatusCode(201);
            }

            return new JsonModel($resultado);

        } catch (\Exception $e) {
            error_log("EXCEPCIÓN: " . $e->getMessage());
            error_log("TRACE: " . $e->getTraceAsString());

            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString() // Solo para desarrollo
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

            // Verificar que la reserva existe antes de intentar eliminarla
            $reserva = $this->reservaService->getReservaById((int) $id);

            if (!$reserva) {
                $this->response->setStatusCode(404);
                return new JsonModel([
                    'success' => false,
                    'message' => 'Reserva no encontrada'
                ]);
            }

            // Llamar al servicio para eliminar la reserva
            $resultado = $this->reservaService->deleteReserva((int) $id);

            if (!$resultado['success']) {
                $this->response->setStatusCode(400);
            }

            return new JsonModel($resultado);

        } catch (\Exception $e) {
            $this->response->setStatusCode(500);
            return new JsonModel([
                'success' => false,
                'message' => 'Error al eliminar reserva: ' . $e->getMessage()
            ]);
        }
    }

}
