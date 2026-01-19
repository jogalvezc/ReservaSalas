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

        if (!$esActualizacion || array_key_exists('nombre', $data)) {
            if (!isset($data['nombre']) || trim($data['nombre']) === '') {
                $errores['nombre'] = 'El nombre es obligatorio';
            } elseif (strlen($data['nombre']) < 3) {
                $errores['nombre'] = 'El nombre debe tener al menos 3 caracteres';
            } elseif (strlen($data['nombre']) > 100) {
                $errores['nombre'] = 'El nombre no puede tener más de 100 caracteres';
            }
        }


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

        if (array_key_exists('activa', $data)) {
            if (!is_bool($data['activa']) && !in_array($data['activa'], [0, 1, '0', '1'], true)) {
                $errores['activa'] = 'El campo activa debe ser booleano';
            }
        }
        return $errores;
    }

    public function updateSala(int $id, array $data): array
    {
        // 1. Verificar que la sala exista
        $sala = $this->salaDao->findById($id);
        if (!$sala) {
            return [
                'success' => false,
                'message' => 'Sala no encontrada'
            ];
        }

        // 2. Validar datos
        $errores = $this->validarDatosSala($data, true);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }

        // 3. Verificar nombre duplicado (excluyendo la sala actual)
        if (isset($data['nombre']) &&
            $this->salaDao->existsNombre($data['nombre'], $id)) {
            return [
                'success' => false,
                'message' => 'Ya existe otra sala con ese nombre'
            ];
        }

        // 4. Actualizar campos
        if (isset($data['nombre'])) {
            $sala->setNombre($data['nombre']);
        }
        if (isset($data['capacidad'])) {
            $sala->setCapacidad((int) $data['capacidad']);
        }
        if (isset($data['activa'])) {
            $sala->setActiva((bool) $data['activa']);
        }

        // 5. Guardar en BD
        $resultado = $this->salaDao->updateSala($sala);

        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al actualizar la sala'
            ];
        }

        return [
            'success' => true,
            'message' => 'Sala actualizada exitosamente',
            'data' => $sala->toArray()
        ];
    }

    public function deleteSala(int $id): array
    {
        $sala = $this->salaDao->findById($id);
        if (!$sala) {
            return [
                'success' => false,
                'message' => 'Sala no encontrada'
            ];
        }
        $resultado = $this->salaDao->deleteSala($id);
        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al eliminar la sala'
            ];
        }
        return [
            'success' => true,
            'message' => 'Sala eliminada exitosamente'
        ];
    }

}