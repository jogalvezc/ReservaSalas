<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\ReservaService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;
use Application\Middleware\CorsMiddleware;

class ReservaController extends AbstractRestfulController
{
    private ReservaService $reservaService;

    public function __construct(ReservaService $reservaService)
    {
        $this->reservaService = $reservaService;
    }

    public function options()
    {
        $response = CorsMiddleware::handlePreflightRequest();
        return $this->response->setContent($response->getContent())
                            ->setHeaders($response->getHeaders());
    }

    public function getList()
    {
        try {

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

        $data = json_decode($this->getRequest()->getContent(), true);

        if (!$data || !is_array($data)) {
            $this->response->setStatusCode(400);
            return new JsonModel([
                'success' => false,
                'message' => 'Datos inválidos'
            ]);
        }

        $resultado = $this->reservaService->updateReserva((int)$id, $data);

        $this->response->setStatusCode(
            $resultado['success'] ? 200 : 400
        );

        return new JsonModel($resultado);

    } catch (\Exception $e) {
        $this->response->setStatusCode(500);
        return new JsonModel([
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ]);
    }
}
    

}