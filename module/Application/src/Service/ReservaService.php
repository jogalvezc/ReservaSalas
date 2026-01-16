<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\ReservaDao;
use Application\Model\Dao\SalaDao;
use Application\Model\Dao\UsuarioDao;
use Application\Model\Entity\Reserva;

class ReservaService
{
    private ReservaDao $reservaDao;
    private SalaDao $salaDao;
    private UsuarioDao $usuarioDao;

    public function __construct(
        ReservaDao $reservaDao,
        SalaDao $salaDao,
        UsuarioDao $usuarioDao
    ) {
        $this->reservaDao = $reservaDao;
        $this->salaDao = $salaDao;
        $this->usuarioDao = $usuarioDao;
    }

    /**
     * Obtener todas las reservas
     */
    public function getAllReservas(): array
    {
        $reservas = $this->reservaDao->findAll();
        return array_map(fn($r) => $r->toArray(), $reservas);
    }

    /**
     * Obtener una reserva por ID
     */
    public function getReservaById(int $id): ?array
    {
        $reserva = $this->reservaDao->findById($id);
        return $reserva ? $reserva->toArray() : null;
    }

    /**
     * Crear una nueva reserva
     */
    public function createReserva(array $data): array
    {
        // 1. VALIDAR datos básicos
        $errores = $this->validarDatosReserva($data);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }

        // 2. Verificar que el USUARIO existe
        $usuario = $this->usuarioDao->findById((int) $data['id_usuario']);
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        // 3. Verificar que la SALA existe
        $sala = $this->salaDao->findById((int) $data['id_sala']);
        if (!$sala) {
            return [
                'success' => false,
                'message' => 'Sala no encontrada'
            ];
        }

        // 4. Verificar CONFLICTO de horario
        // ✅ CORREGIDO: Usar getId_sala() del objeto completo
        if ($this->reservaDao->hayConflicto(
            $sala->getIdSala(),
            $data['fecha'],
            $data['hora_inicio'],
            $data['hora_fin']
        )) {
            return [
                'success' => false,
                'message' => 'La sala ya está reservada en ese horario'
            ];
        }

        // 5. Crear entidad Reserva (DOMINIO)
        // ✅ IMPORTANTE: Pasamos los OBJETOS completos, no solo IDs
        $reserva = new Reserva();
        $reserva->setUsuario($usuario)    // ← Objeto Usuario completo
                ->setSala($sala)          // ← Objeto Sala completo
                ->setFecha($data['fecha'])
                ->setHoraInicio($data['hora_inicio'])
                ->setHoraFin($data['hora_fin']);

        // 6. PERSISTIR en base de datos
        if (!$this->reservaDao->insertReserva($reserva)) {
            return [
                'success' => false,
                'message' => 'Error al guardar la reserva en la base de datos'
            ];
        }

        // 7. Retornar éxito con datos
        return [
            'success' => true,
            'message' => 'Reserva creada correctamente',
            'data' => [
                'id_reserva' => $reserva->getIdReserva(),
                'fecha' => $reserva->getFecha(),
                'hora_inicio' => $reserva->getHoraInicio(),
                'hora_fin' => $reserva->getHoraFin(),
                'id_usuario' => $usuario->getId_usuario(),
                'id_sala' => $sala->getIdSala(),
                'usuario' => [
                    'id_usuario' => $usuario->getId_usuario(),
                    'username' => $usuario->getUsername()
                ],
                'sala' => [
                    'id_sala' => $sala->getIdSala(),
                    'nombre' => $sala->getNombre()
                ]
            ]
        ];
    }

    private function validarDatosReserva(array $data): array
    {
        $errores = [];

        // Validar id_usuario
        if (empty($data['id_usuario'])) {
            $errores['id_usuario'] = 'El ID del usuario es requerido';
        } elseif (!is_numeric($data['id_usuario'])) {
            $errores['id_usuario'] = 'El ID del usuario debe ser numérico';
        }

        // Validar id_sala
        if (empty($data['id_sala'])) {
            $errores['id_sala'] = 'El ID de la sala es requerido';
        } elseif (!is_numeric($data['id_sala'])) {
            $errores['id_sala'] = 'El ID de la sala debe ser numérico';
        }

        // Validar fecha
        if (empty($data['fecha'])) {
            $errores['fecha'] = 'La fecha es requerida';
        } elseif (!$this->validarFormatoFecha($data['fecha'])) {
            $errores['fecha'] = 'Formato de fecha inválido (use YYYY-MM-DD)';
        }

        // Validar hora_inicio
        if (empty($data['hora_inicio'])) {
            $errores['hora_inicio'] = 'La hora de inicio es requerida';
        } elseif (!$this->validarFormatoHora($data['hora_inicio'])) {
            $errores['hora_inicio'] = 'Formato de hora inválido (use HH:MM:SS)';
        }

        // Validar hora_fin
        if (empty($data['hora_fin'])) {
            $errores['hora_fin'] = 'La hora de fin es requerida';
        } elseif (!$this->validarFormatoHora($data['hora_fin'])) {
            $errores['hora_fin'] = 'Formato de hora inválido (use HH:MM:SS)';
        }

        // Validar que hora_fin > hora_inicio
        if (isset($data['hora_inicio']) && isset($data['hora_fin'])) {
            if (strtotime($data['hora_fin']) <= strtotime($data['hora_inicio'])) {
                $errores['hora_fin'] = 'La hora de fin debe ser posterior a la hora de inicio';
            }
        }

        return $errores;
    }

    /**
     * Validar formato de fecha YYYY-MM-DD
     */
    private function validarFormatoFecha(string $fecha): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $fecha);
        return $d && $d->format('Y-m-d') === $fecha;
    }

    /**
     * Validar formato de hora HH:MM:SS
     */
    private function validarFormatoHora(string $hora): bool
    {
        return preg_match('/^([01]?[0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/', $hora) === 1;
    }

    public function updateReserva(int $idReserva, array $data): array
    {
        // 1. Verificar que la reserva exista
        $reservaExistente = $this->reservaDao->findById($idReserva);
        if (!$reservaExistente) {
            return [
                'success' => false,
                'message' => 'Reserva no encontrada'
            ];
        }

        // 2. Validar datos
        $errores = $this->validarDatosReserva($data);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }

        // 3. Verificar usuario
        $usuario = $this->usuarioDao->findById((int)$data['id_usuario']);
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        // 4. Verificar sala
        $sala = $this->salaDao->findById((int)$data['id_sala']);
        if (!$sala) {
            return [
                'success' => false,
                'message' => 'Sala no encontrada'
            ];
        }

        // 5. Verificar conflicto (excluyendo esta reserva)
        if ($this->reservaDao->hayConflicto(
            $sala->getIdSala(),
            $data['fecha'],
            $data['hora_inicio'],
            $data['hora_fin'],
            $idReserva
        )) {
            return [
                'success' => false,
                'message' => 'La sala ya está reservada en ese horario'
            ];
        }

        // 6. Actualizar entidad
        $reservaExistente
            ->setUsuario($usuario)
            ->setSala($sala)
            ->setFecha($data['fecha'])
            ->setHoraInicio($data['hora_inicio'])
            ->setHoraFin($data['hora_fin']);

        // 7. Persistir
        if (!$this->reservaDao->updateReserva($reservaExistente)) {
            return [
                'success' => false,
                'message' => 'No se pudo actualizar la reserva'
            ];
        }

        return [
            'success' => true,
            'message' => 'Reserva actualizada correctamente',
            'data' => $reservaExistente->toArray()
        ];
    }
}