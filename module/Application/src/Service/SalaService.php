<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\SalaDao;
use Application\Model\Entity\Sala;


class SalaService
{
    private SalaDao $salaDao;

    public function __construct(SalaDao $salaDao)
    {
        $this->salaDao = $salaDao;
    }

    public function getAllSalas(): array
    {
        $salas = $this->salaDao->findAll();
        return array_map(function($sala) {
            return $sala->toArray();
        }, $salas);
    }

    public function getSalaById(int $id): ?array
    {
        $sala = $this->salaDao->findById($id);
        if (!$sala) {
            return null;
        }
        return $sala->toArray();
    }
    
    public function createSala(array $data): array
    {
        // 1. VALIDAR datos
        $errores = $this->validarDatosSala($data);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }

        // 2. Verificar si el nombre ya existe
        if ($this->salaDao->existsNombre($data['nombre'])) {
            return [
                'success' => false,
                'message' => 'Ya existe una sala con ese nombre'
            ];
        }

        // 3. Crear entidad Sala
        $sala = new Sala();
        $sala->setNombre($data['nombre'])
            ->setCapacidad((int) $data['capacidad'])
            ->setActiva(true);

        // 4. Guardar en BD
        $resultado = $this->salaDao->insertSala($sala);

        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al crear la sala'
            ];
        }

        return [
            'success' => true,
            'message' => 'Sala creada exitosamente',
            'data' => $sala->toArray()
        ];
    }

    private function validarDatosSala(array $data, bool $esActualizacion = false): array
    {
        $errores = [];

        // =========================
        // NOMBRE
        // =========================
        if (!$esActualizacion || array_key_exists('nombre', $data)) {
            if (!isset($data['nombre']) || trim($data['nombre']) === '') {
                $errores['nombre'] = 'El nombre es obligatorio';
            } elseif (strlen($data['nombre']) < 3) {
                $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres';
            } elseif (strlen($data['nombre']) > 100) {
                $errores['nombre'] = 'El nombre no puede tener más de 100 caracteres';
            }
        }

        // =========================
        // CAPACIDAD
        // =========================
        if (!$esActualizacion || array_key_exists('capacidad', $data)) {
            if (!isset($data['capacidad'])) {
                $errores['capacidad'] = 'La capacidad es obligatoria';
            } elseif (!is_numeric($data['capacidad'])) {
                $errores['capacidad'] = 'La capacidad debe ser numérica';
            } elseif ((int)$data['capacidad'] < 1) {
                $errores['capacidad'] = 'La capacidad debe ser mayor a 0';
            } elseif ((int)$data['capacidad'] > 1000) {
                $errores['capacidad'] = 'La capacidad no puede ser mayor a 1000';
            }
        }

        // =========================
        // ACTIVA (opcional)
        // =========================
        if (array_key_exists('activa', $data)) {
            if (!is_bool($data['activa']) && !in_array($data['activa'], [0, 1, '0', '1'], true)) {
                $errores['activa'] = 'El campo activa debe ser booleano';
            }
        }

        return $errores;
    }


}