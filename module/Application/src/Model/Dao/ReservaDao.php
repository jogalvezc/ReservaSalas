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

    public function findAll(): array
    {
        $sql = 'SELECT r.*, u.id_usuario, u.username, s.id_sala, s.nombre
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

    public function findById(int $id): ?Reserva
    {
        $sql = 'SELECT r.*, u.id_usuario, u.username, s.id_sala, s.nombre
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


    private function hidratar(array $row): Reserva
    {
        $usuario = (new Usuario())
            ->setId_usuario((int) $row['id_usuario'])
            ->setUsername($row['username']);

        $sala = (new Sala())
            ->setId_sala((int) $row['id_sala'])
            ->setNombre($row['nombre']);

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
}