<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Application\Service\SalaService;
use Laminas\Mvc\Controller\AbstractRestfulController;
use Laminas\View\Model\JsonModel;

class SalaController extends AbstractRestfulController
{
    private SalaService $salaService;

    public function __construct(SalaService $salaService)
    {
        $this->salaService = $salaService;
    }

    public function getList()
    {
        try {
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
}