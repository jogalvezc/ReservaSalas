<?php

declare(strict_types=1);

namespace Application\Model\Dao;

use Application\Model\Entity\Sala;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Select;


class SalaDao
{
    private Adapter $dbAdapter;
    private string $tableName = 'salas';

    public function __construct(Adapter $dbAdapter)
    {
        $this->dbAdapter = $dbAdapter;
    }

    public function findAll(): array
    {
        $sql = "SELECT * FROM salas ORDER BY id_sala ASC";
        $statement = $this->dbAdapter->createStatement($sql);
        $result = $statement->execute();
        
        $salas = [];
        foreach ($result as $row) {
            $salas[] = Sala::fromArray($row);
        }
        
        return $salas;
    }

    public function findById(int $id): ?Sala
    {
        $sql = "SELECT * FROM salas WHERE id_sala = :id_sala";
        $statement = $this->dbAdapter->createStatement($sql);
        $result = $statement->execute(['id_sala' => $id]);
        $row = $result->current();
        
        if (!$row) {
            return null;
        }
        
        return Sala::fromArray((array) $row);
    }

    public function insertSala(Sala $sala): bool
    {
        $sql = "INSERT INTO salas (nombre, capacidad, activa) VALUES (?, ?, ?)";
        try{
            $statement = $this->dbAdapter->createStatement($sql);
            $statement->execute([
                $sala->getNombre(),
                $sala->getCapacidad(),
                $sala->isActiva() ? 1 : 0,
            ]);

            // Obtener el ID generado
            $sala->setId_sala((int) $this->dbAdapter->getDriver()->getLastGeneratedValue());

            return true;
        } catch (\Exception $e) {
            error_log("Error al guardar sala: " . $e->getMessage());
            return false;
        }
    }

    public function existsNombre(string $nombre, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) as count FROM salas WHERE nombre = ?';
        $params = [$nombre];

        if ($excludeId !== null) {
            $sql .= ' AND id_sala != ?';
            $params[] = $excludeId;
        }

        $statement = $this->dbAdapter->createStatement($sql);
        $result = $statement->execute($params);
        $row = $result->current();

        return ((int)$row['count']) > 0;
    }

    public function updateSala(Sala $Sala): bool
    {
        $sql = "UPDATE salas SET nombre = ?, capacidad = ?, activa = ? WHERE id_sala = ?";
        try {
            $statement = $this->dbAdapter->createStatement($sql);
            $result = $statement->execute([
                $Sala->getNombre(),
                $Sala->getCapacidad(),
                $Sala->isActiva() ? 1 : 0,
                $Sala->getIdSala(),
            ]);
            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al actualizar sala: " . $e->getMessage());
            return false;
        }
    }

    public function deleteSala(int $id): bool
    {
        $sql = "UPDATE salas SET activa = 0 WHERE id_sala = ?";
        try {
            $statement = $this -> dbAdapter->createStatement($sql);
            $result = $statement->execute([$id]);
            return $result->getAffectedRows() > 0;
        }catch(\Exception $e){
            error_log("Error al eliminar sala: " . $e->getMessage());
            return false;
        }
    }
}
