<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\ReservaService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;


class ReservaController extends AbstractRestfulController
{
    private ReservaService $reservaService;

    public function __construct(ReservaService $reservaService)
    {
        $this->reservaService = $reservaService;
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
}