<?php

declare(strict_types=1);

namespace Application\Model\Dao;

use Application\Model\Entity\Usuario;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Select;
use Exception;

class UsuarioDao
{
    private $adapter;
    private string $tableName = 'usuarios';

    public function __construct($adapter)
    {
        $this->adapter = $adapter;
    }

    public function findById(int $id): ?Usuario
    {
        $sql = "SELECT * FROM usuarios WHERE id_usuario = :id";
        $statement = $this->adapter->createStatement($sql);
        $result = $statement->execute(['id' => $id]);
        $row = $result->current();
        if (!$row) {
            return null;
        }
        return Usuario::fromArray((array) $row);
    }

    public function findByUsername(string $username): ?Usuario
    {
        $sql = "SELECT * FROM usuarios WHERE username = :username";
        $statement = $this->adapter->createStatement($sql);
        $result = $statement->execute(['username' => $username]);
        $row = $result->current();
        if (!$row) {
            return null;
        }
        return Usuario::fromArray((array) $row);
    }

    public function findAll(): array
    {
        $sql = 'SELECT * FROM usuarios ORDER BY created_at DESC';
        $statement = $this->adapter->query($sql);
        $results = $statement->execute();
        $usuarios = [];
        foreach ($results as $row) {
            $usuarios[] = Usuario::fromArray($row);
        }
        return $usuarios;
    }

    public function existsUsername(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) as count FROM usuarios WHERE username = :username';
        $params = ['username' => $username];
        if ($excludeId !== null) {
            $sql .= ' AND id_usuario != :excludeId';
            $params['excludeId'] = $excludeId;
        }
        $statement = $this->adapter->query($sql);
        $result = $statement->execute($params);
        $row = $result->current();
        return (int)$row['count'] > 0;
    }

    public function insert(Usuario $usuario): int
    {
        $sql = "INSERT INTO usuarios
                (username, password_hash, rol, activo, created_at)
                VALUES (?, ?, ?, ?, NOW())";
        try {
            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([
                $usuario->getUsername(),
                $usuario->getPassword_hash(),
                $usuario->getRol(),
                $usuario->isActivo() ? 1 : 0,
            ]);
            $lastInsertId = $this->adapter->getDriver()->getConnection()->getLastGeneratedValue();
            if (!$lastInsertId) {
                $connection = $this->adapter->getDriver()->getConnection();
                $lastInsertId = $connection->getResource()->lastInsertId();
            }
            return $lastInsertId ?: false;
        } catch (\Exception $e) {
            error_log("Error al crear usuario: " . $e->getMessage());
            return false;
        }
    }

    public function update(Usuario $usuario): bool
    {
        $sql = "UPDATE usuarios SET
                username = ?,
                rol = ?,
                activo = ?
                WHERE id_usuario = ?";
        try {
            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([
                $usuario->getUsername(),
                $usuario->getRol(),
                $usuario->isActivo() ? 1 : 0,
                $usuario->getId_usuario(),
            ]);
            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            return false;
        }
    }

    public function delete(int $id): bool
    {
        $sql = "UPDATE usuarios SET activo = 0 WHERE id_usuario = :id";
        try {
            $stmt = $this->adapter->query($sql);
            $result = $stmt->execute(['id' => $id]);
            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al desactivar usuario: " . $e->getMessage());
            return false;
        }
    }


    public function updatePassword(int $id, string $hashedPassword): bool
    {
        try {
            $sql = "UPDATE usuarios SET password_hash = :password_hash, fecha_actualizacion = NOW() WHERE id_usuario = :id";
            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([
                'password_hash' => $hashedPassword,
                'id' => $id
            ]);
            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al actualizar password: " . $e->getMessage());
            return false;
        }
    }
}