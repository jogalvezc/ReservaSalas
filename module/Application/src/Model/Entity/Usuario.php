<?php

declare(strict_types=1);

namespace Application\Model\Entity;

/**
 * Entidad Usuario
 * Representa un usuario del sistema
 */
class Usuario
{
    private ?int $id_usuario = null;
    private ?string $username = null;
    private ?string $password_hash = null;
    private string $rol = 'usuario'; // 'admin' o 'usuario'
    private bool $activo = true;
    private ?string $created_at = null;
    

    // ============================================
    // GETTERS
    // ============================================

    public function getId_usuario(): ?int
    {
        return $this->id_usuario;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function getPassword_hash(): ?string
    {
        return $this->password_hash;
    }

    public function getRol(): string
    {
        return $this->rol;
    }

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function getCreated_at(): ?string
    {
        return $this->created_at;
    }

    // ============================================
    // SETTERS
    // ============================================

    public function setId_usuario(?int $id_usuario): self
    {
        $this->id_usuario = $id_usuario;
        return $this;
    }

    public function setUsername(?string $username): self
    {
        $this->username = $username;
        return $this;
    }

    public function setPassword_hash(?string $password_hash): self
    {
        $this->password_hash = $password_hash;
        return $this;
    }

    public function setRol(string $rol): self
    {
        $this->rol = $rol;
        return $this;
    }

    public function setActivo(bool $activo): self
    {
        $this->activo = $activo;
        return $this;
    }

    public function setCreated_at(?string $created_at): self
    {
        $this->created_at = $created_at;
        return $this;
    }

    // ============================================
    // MÉTODOS AUXILIARES
    // ============================================

    /**
     * Convierte la entidad a un array (útil para JSON)
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id_usuario,
            'username' => $this->username,
            'rol' => $this->rol,
            'activo' => $this->activo,
            'fecha_creacion' => $this->created_at,
            // NO incluimos el password por seguridad
        ];
    }
    /**
     * Crea una entidad desde un array (útil para hidratar desde BD)
     */
    public static function fromArray(array $data): self
    {
        $usuario = new self();
        
        if (isset($data['id_usuario'])) {
            $usuario->setId_usuario((int) $data['id_usuario']);
        }
        if (isset($data['username'])) {
            $usuario->setUsername($data['username']);
        }
        if (isset($data['password'])) {
            $usuario->setPassword_hash($data['password']);
        }
        if (isset($data['rol'])) {
            $usuario->setRol($data['rol']);
        }
        if (isset($data['activo'])) {
            $usuario->setActivo((bool) $data['activo']);
        }
        if (isset($data['created_at'])) {
            $usuario->setCreated_at($data['created_at']);
        }

        return $usuario;
    }

    /**
     * Verifica si el usuario es administrador
     */
    public function isAdmin(): bool
    {
        return $this->rol === 'admin';
    }

}