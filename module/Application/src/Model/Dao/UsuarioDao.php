<?php

declare(strict_types=1);

namespace Application\Model\Dao;

use Application\Model\Entity\Usuario;
use Laminas\Db\Adapter\Adapter;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Select;
use Exception;

/**
 * DAO (Data Access Object) para Usuario
 * Maneja TODAS las operaciones de BD relacionadas con usuarios
 */
class UsuarioDao
{
    private $adapter;
    private string $tableName = 'usuarios';

    public function __construct($adapter)
    {
        $this->adapter = $adapter;
    }

    // ============================================
    // CRUD BÁSICO
    // ============================================

    /**
     * Buscar usuario por ID
     */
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

    /**
     * Buscar usuario por username
     */
    public function findByUsername(string $username): ?Usuario
    {
        $sql = 'SELECT * FROM usuarios WHERE username = :username';
        $statement = $this->adapter->query($sql);
        $result = $statement->execute(['username' => $username]);

        if ($result->count() === 0) {
            return null;
        }

        $row = $result->current();
        return Usuario::fromArray($row);
    }

    /**
     * Buscar usuario por email
     */
    public function findByEmail(string $email): ?Usuario
    {
        $sql = 'SELECT * FROM usuarios WHERE email = :email';
        $statement = $this->adapter->createStatement($sql);
        $result = $statement->execute(['email' => $email]);

        if ($result->count() === 0) {
            return null;
        }

        $row = $result->current();
        return Usuario::fromArray((array) $row);
    }

    /**
     * Obtener todos los usuarios
     */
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

    /**
     * Crear un nuevo usuario
     */
    public function create(Usuario $usuario): bool
    {
        $sql = "INSERT INTO usuarios 
                (username, password_hash, rol, activo, created_at) 
                VALUES (?, ?, ?, ?, NOW())";

        try {
            $statement = $this->adapter->getDriver()->getConnection()->prepare($sql);
            $result = $statement->execute([
                $usuario->getUsername(),
                $usuario->getPassword_hash(),
                $usuario->getRol(),
                $usuario->isActivo() ? 1 : 0,
            ]);

            return $result->getGeneratedValue();
        } catch (\Exception $e) {
            error_log("Error al crear usuario: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualizar un usuario existente
     */
    public function update(Usuario $usuario): bool
    {
        $sql = "UPDATE usuarios SET 
                username = ?,
                email = ?,
                nombre = ?,
                apellido = ?,
                rol = ?,
                activo = ?,
                fecha_actualizacion = NOW()
                WHERE id = ?";

        try {
            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([
                $usuario->getUsername(),
                $usuario->getEmail(),
                $usuario->getNombre(),
                $usuario->getApellido(),
                $usuario->getRol(),
                $usuario->isActivo() ? 1 : 0,
                $usuario->getId(),
            ]);

            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualiza el password de un usuario
     */
    public function updatePassword(int $id, string $hashedPassword): bool
    {
        try {
            $sql = "UPDATE usuarios 
                    SET password = :password, 
                        fecha_actualizacion = NOW() 
                    WHERE id = :id";

            $statement = $this->adapter->createStatement($sql);
            $result = $statement->execute([
                'password' => $hashedPassword,
                'id' => $id
            ]);

            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al actualizar password: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Eliminar usuario (borrado lógico)
     */
    public function delete(int $id): bool
    {
        $sql = "UPDATE usuarios SET activo = 0 WHERE id = :id";
        
        try {
            $stmt = $this->adapter->query($sql);
            $result = $stmt->execute(['id' => $id]);
            return $result->getAffectedRows() > 0;
        } catch (\Exception $e) {
            error_log("Error al desactivar usuario: " . $e->getMessage());
            return false;
        }
    }


}