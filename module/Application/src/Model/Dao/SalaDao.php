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
}
