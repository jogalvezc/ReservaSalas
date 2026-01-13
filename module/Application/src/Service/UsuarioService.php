<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\UsuarioDao;
use Application\Model\Entity\Usuario;

/**
 * Servicio de Usuario
 * Contiene TODA la lógica de negocio relacionada con usuarios
 */
class UsuarioService
{
    private UsuarioDao $usuarioDao;

    public function __construct(UsuarioDao $usuarioDao)
    {
        $this->usuarioDao = $usuarioDao;
    }

    // ============================================
    // OPERACIONES PRINCIPALES
    // ============================================

    /**
     * Obtener todos los usuarios
     */
    public function getAllUsuarios(): array
    {
        $usuarios = $this->usuarioDao->findAll();
        
        // Convertir a array para JSON (sin passwords)
        return array_map(function($usuario) {
            return $usuario->toArray();
        }, $usuarios);
    }

    /**
     * Obtener un usuario por ID
     */
    public function getUsuarioById(int $id): ?array
    {
        $usuario = $this->usuarioDao->findById($id);
        
        if (!$usuario) {
            return null;
        }

        return $usuario->toArray();
    }

    /**
     * Crear un nuevo usuario
     */
    public function createUsuario(array $data): array
    {
        // 1. VALIDAR datos
        $errores = $this->validarDatosUsuario($data);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }

        // 2. Verificar si username ya existe
        if ($this->usuarioDao->existsUsername($data['username'])) {
            return [
                'success' => false,
                'message' => 'El username ya está en uso'
            ];
        }
        // 4. Hashear password
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

        // 5. Crear entidad Usuario
        $usuario = new Usuario();
        $usuario->setUsername($data['username'])
                ->setPassword_hash($hashedPassword)
                ->setRol($data['rol'] ?? 'usuario')
                ->setActivo(true);

        // 6. Guardar en BD
        $resultado = $this->usuarioDao->save($usuario);

        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al crear el usuario'
            ];
        }

        return [
            'success' => true,
            'message' => 'Usuario creado exitosamente',
            'data' => $usuario->toArray()
        ];
    }

    /**
     * Actualizar un usuario
     */
    public function updateUsuario(int $id, array $data): array
    {
        // 1. Verificar que el usuario exista
        $usuario = $this->usuarioDao->findById($id);
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        // 2. Validar datos (sin password obligatorio)
        $errores = $this->validarDatosUsuario($data, true, $id);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }

        // 3. Verificar username duplicado (excluyendo el usuario actual)
        if (isset($data['username']) && 
            $this->usuarioDao->existsUsername($data['username'], $id)) {
            return [
                'success' => false,
                'message' => 'El username ya está en uso'
            ];
        }

        // 4. Verificar email duplicado (excluyendo el usuario actual)
        if (isset($data['email']) && 
            $this->usuarioDao->existsEmail($data['email'], $id)) {
            return [
                'success' => false,
                'message' => 'El email ya está registrado'
            ];
        }

        // 5. Actualizar campos
        if (isset($data['username'])) {
            $usuario->setUsername($data['username']);
        }
        if (isset($data['email'])) {
            $usuario->setEmail($data['email']);
        }
        if (isset($data['nombre'])) {
            $usuario->setNombre($data['nombre']);
        }
        if (isset($data['apellido'])) {
            $usuario->setApellido($data['apellido']);
        }
        if (isset($data['rol'])) {
            $usuario->setRol($data['rol']);
        }
        if (isset($data['activo'])) {
            $usuario->setActivo((bool) $data['activo']);
        }

        // 6. Guardar en BD
        $resultado = $this->usuarioDao->update($usuario);

        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al actualizar el usuario'
            ];
        }

        return [
            'success' => true,
            'message' => 'Usuario actualizado exitosamente',
            'data' => $usuario->toArray()
        ];
    }

    /**
     * Cambiar contraseña de un usuario
     */
    public function changePassword(int $id, string $oldPassword, string $newPassword): array
    {
        // 1. Obtener usuario
        $usuario = $this->usuarioDao->findById($id);
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        // 2. Verificar contraseña actual
        if (!password_verify($oldPassword, $usuario->getPassword())) {
            return [
                'success' => false,
                'message' => 'Contraseña actual incorrecta'
            ];
        }

        // 3. Validar nueva contraseña
        if (strlen($newPassword) < 6) {
            return [
                'success' => false,
                'message' => 'La nueva contraseña debe tener al menos 6 caracteres'
            ];
        }

        // 4. Hashear y guardar
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        $resultado = $this->usuarioDao->updatePassword($id, $hashedPassword);

        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al cambiar la contraseña'
            ];
        }

        return [
            'success' => true,
            'message' => 'Contraseña actualizada exitosamente'
        ];
    }

    /**
     * Eliminar (desactivar) un usuario
     */
    public function deleteUsuario(int $id): array
    {
        $usuario = $this->usuarioDao->findById($id);
        
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        $resultado = $this->usuarioDao->delete($id);

        if (!$resultado) {
            return [
                'success' => false,
                'message' => 'Error al eliminar el usuario'
            ];
        }

        return [
            'success' => true,
            'message' => 'Usuario eliminado exitosamente'
        ];
    }

    // ============================================
    // VALIDACIONES
    // ============================================

    /**
     * Valida los datos de un usuario
     */
    private function validarDatosUsuario(array $data, bool $esActualizacion = false, ?int $idUsuario = null): array
    {
        $errores = [];

        // Username (obligatorio solo en creación)
        if (!$esActualizacion || isset($data['username'])) {
            if (empty($data['username'])) {
                $errores['username'] = 'El username es obligatorio';
            } elseif (strlen($data['username']) < 3) {
                $errores['username'] = 'El username debe tener al menos 3 caracteres';
            }
        }

        // Password (obligatorio solo en creación)
        if (!$esActualizacion) {
            if (empty($data['password'])) {
                $errores['password'] = 'El password es obligatorio';
            } elseif (strlen($data['password']) < 6) {
                $errores['password'] = 'El password debe tener al menos 6 caracteres';
            }
        }

        // Rol (si se proporciona)
        if (isset($data['rol'])) {
            if (!in_array($data['rol'], ['admin', 'usuario'])) {
                $errores['rol'] = 'El rol debe ser "admin" o "usuario"';
            }
        }

        return $errores;
    }

    /**
     * Buscar usuario por username (útil para login)
     */
    public function findByUsername(string $username): ?Usuario
    {
        return $this->usuarioDao->findByUsername($username);
    }

    /**
     * Verifica si las credenciales son válidas
     */
    public function verificarCredenciales(string $username, string $password): ?Usuario
    {
        $usuario = $this->usuarioDao->findByUsername($username);

        if (!$usuario) {
            return null;
        }

        if (!$usuario->isActivo()) {
            return null;
        }

        if (password_verify($password, $usuario->getPassword())) {
            return $usuario;
        }

        return null;
    }
}