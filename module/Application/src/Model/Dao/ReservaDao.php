<?php

declare(strict_types=1);

namespace Application\Model\Dao;

use Application\Model\Entity\Reserva;
use Application\Model\Entity\Usuario;
use Application\Model\Entity\Sala;
use Laminas\Db\Adapter\Adapter;

class ReservaDao
{
    private $adapter;

    public function __construct($adapter)
    {
        $this->adapter = $adapter;
    }

    /**
     * Obtener todas las reservas con JOIN
     */
    public function findAll(): array
    {
        $sql = 'SELECT r.*, u.id_usuario, u.username, u.rol, u.activo, s.id_sala, s.nombre, s.capacidad, s.activa
                FROM reservas r
                JOIN usuarios u ON u.id_usuario = r.id_usuario
                JOIN salas s ON s.id_sala = r.id_sala
                ORDER BY r.id_reserva ASC';

        $statement = $this->adapter->createStatement($sql);
        $resultSet = $statement->execute();

        $reservas = [];
        foreach ($resultSet as $row) {
            $reservas[] = $this->hidratar((array) $row);
        }

        return $reservas;
    }

    /**
     * Buscar reserva por ID con JOIN
     */
    public function findById(int $id): ?Reserva
    {
        $sql = 'SELECT r.*, u.id_usuario, u.username, u.rol, u.activo, s.id_sala, s.nombre, s.capacidad, s.activa
                FROM reservas r
                JOIN usuarios u ON u.id_usuario = r.id_usuario
                JOIN salas s ON s.id_sala = r.id_sala
                WHERE r.id_reserva = ?
                LIMIT 1';

        $statement = $this->adapter->createStatement($sql);
        $result = $statement->execute([$id]);

        $row = $result->current();

        if (!$row) {
            return null;
        }

        return $this->hidratar((array) $row);
    }

    /**
     * Hidratar una Reserva con Usuario y Sala
     */
    private function hidratar(array $row): Reserva
    {
        $usuario = (new Usuario())
            ->setId_usuario((int) $row['id_usuario'])
            ->setUsername($row['username'])
            ->setRol($row['rol'])
            ->setActivo((bool)$row['activo']);

        $sala = (new Sala())
            ->setId_sala((int) $row['id_sala'])
            ->setNombre($row['nombre'])
            ->setCapacidad((int)$row['capacidad'])
            ->setActiva((bool)$row['activa']);

        $reserva = (new Reserva())
            ->setIdReserva((int) $row['id_reserva'])
            ->setFecha($row['fecha'])
            ->setHoraInicio($row['hora_inicio'])
            ->setHoraFin($row['hora_fin'])
            ->setCreatedAt($row['created_at'] ?? null)
            ->setUsuario($usuario)
            ->setSala($sala);

        return $reserva;
    }

    /**
     * Insertar una nueva reserva
     */
    public function insertReserva(Reserva $reserva): bool
    {
        $sql = 'INSERT INTO reservas (id_usuario, id_sala, fecha, hora_inicio, hora_fin, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())';

        try {
            // ✅ Usar métodos auxiliares que validan null
            $idUsuario = $reserva->getIdUsuario();
            $idSala = $reserva->getIdSala();

            if (!$idUsuario || !$idSala) {
                error_log('Error: Usuario o Sala no tienen IDs válidos');
                error_log('id_usuario: ' . ($idUsuario ?? 'NULL'));
                error_log('id_sala: ' . ($idSala ?? 'NULL'));
                return false;
            }

            // Validar datos adicionales
            if (!$reserva->getFecha() || !$reserva->getHoraInicio() || !$reserva->getHoraFin()) {
                error_log('Error: Faltan datos de fecha u horario');
                return false;
            }

            // Debug
            error_log("=== INSERTANDO RESERVA ===");
            error_log("ID Usuario: $idUsuario");
            error_log("ID Sala: $idSala");
            error_log("Fecha: " . $reserva->getFecha());
            error_log("Hora inicio: " . $reserva->getHoraInicio());
            error_log("Hora fin: " . $reserva->getHoraFin());

            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([
                $idUsuario,                    // ✅ INT: id_usuario
                $idSala,                       // ✅ INT: id_sala
                $reserva->getFecha(),          // ✅ DATE: fecha
                $reserva->getHoraInicio(),     // ✅ TIME: hora_inicio
                $reserva->getHoraFin(),        // ✅ TIME: hora_fin
            ]);

            // Obtener el ID generado
            $generatedId = $this->adapter->getDriver()->getLastGeneratedValue();
            $reserva->setIdReserva((int) $generatedId);

            error_log("✅ Reserva insertada con ID: $generatedId");
            return true;

        } catch (\Throwable $e) {
            error_log('=== ❌ ERROR AL GUARDAR RESERVA ===');
            error_log('Mensaje: ' . $e->getMessage());
            error_log('Código: ' . $e->getCode());
            error_log('Archivo: ' . $e->getFile() . ':' . $e->getLine());
            error_log('SQL: ' . $sql);
            error_log('Stack trace: ' . $e->getTraceAsString());
            
            return false;
        }
    }

    /**
     * Verificar si hay conflicto de horario
     */
    public function hayConflicto(
        int $idSala,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        ?int $excludeId = null
    ): bool {
        $sql = 'SELECT COUNT(*) AS total
                FROM reservas
                WHERE id_sala = ?
                AND fecha = ?
                AND (
                    (hora_inicio < ? AND hora_fin > ?) OR
                    (hora_inicio >= ? AND hora_inicio < ?) OR
                    (hora_fin > ? AND hora_fin <= ?)
                )';
        
        $params = [
            $idSala,
            $fecha,
            $horaFin,
            $horaInicio,
            $horaInicio,
            $horaFin,
            $horaInicio,
            $horaFin,
        ];

        if ($excludeId !== null) {
            $sql .= ' AND id_reserva != ?';
            $params[] = $excludeId;
        }

        try {
            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute($params);
            $row = $result->current();

            return ((int) $row['total']) > 0;

        } catch (\Throwable $e) {
            error_log('Error al verificar conflicto: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Eliminar una reserva por ID
     */
    public function deleteReserva(int $id): bool
    {
        $sql = 'DELETE FROM reservas WHERE id_reserva = ?';

        try {
            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([$id]);
            
            return $result->getAffectedRows() > 0;

        } catch (\Throwable $e) {
            error_log('Error al eliminar reserva: ' . $e->getMessage());
            return false;
        }
    }
}