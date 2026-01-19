<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\UsuarioDao;
use Application\Model\Entity\Usuario;

class UsuarioService
{
    private UsuarioDao $usuarioDao;

    public function __construct(UsuarioDao $usuarioDao)
    {
        $this->usuarioDao = $usuarioDao;
    }

    public function getAllUsuarios(): array
    {
        $usuarios = $this->usuarioDao->findAll();
        return array_map(function($usuario) {
            return $usuario->toArray();
        }, $usuarios);
    }

    public function getUsuarioById(int $id): ?array
    {
        $usuario = $this->usuarioDao->findById($id);
        if (!$usuario) {
            return null;
        }
        return $usuario->toArray();
    }

    public function createUsuario(array $data): array
    {
        $errores = $this->validarDatosUsuario($data);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }
        if ($this->usuarioDao->existsUsername($data['username'])) {
            return [
                'success' => false,
                'message' => 'El username ya está en uso'
            ];
        }
        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);
        $usuario = new Usuario();
        $usuario->setUsername($data['username'])
                ->setPassword_hash($hashedPassword)
                ->setRol($data['rol'] ?? 'usuario')
                ->setActivo(true);
        $resultado = $this->usuarioDao->insert($usuario);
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

    public function updateUsuario(int $id, array $data): array
    {
        $usuario = $this->usuarioDao->findById($id);
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }
        $errores = $this->validarDatosUsuario($data, true, $id);
        if (!empty($errores)) {
            return [
                'success' => false,
                'message' => 'Errores de validación',
                'errores' => $errores
            ];
        }
        if (isset($data['username']) &&
            $this->usuarioDao->existsUsername($data['username'], $id)) {
            return [
                'success' => false,
                'message' => 'El username ya está en uso'
            ];
        }
        if (isset($data['username'])) {
            $usuario->setUsername($data['username']);
        }
        if (isset($data['rol'])) {
            $usuario->setRol($data['rol']);
        }
        if (isset($data['activo'])) {
            $usuario->setActivo((bool) $data['activo']);
        }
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

    public function changePassword(int $id, string $oldPassword, string $newPassword): array
    {
        $usuario = $this->usuarioDao->findById($id);
        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }
        if (!password_verify($oldPassword, $usuario->getPassword_hash())) {
            return [
                'success' => false,
                'message' => 'Contraseña actual incorrecta'
            ];
        }
        if (strlen($newPassword) < 6) {
            return [
                'success' => false,
                'message' => 'La nueva contraseña debe tener al menos 6 caracteres'
            ];
        }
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

    private function validarDatosUsuario(array $data, bool $esActualizacion = false, ?int $idUsuario = null): array
    {
        $errores = [];
        if (!$esActualizacion || isset($data['username'])) {
            if (empty($data['username'])) {
                $errores['username'] = 'El username es obligatorio';
            } elseif (strlen($data['username']) < 3) {
                $errores['username'] = 'El username debe tener al menos 3 caracteres';
            }
        }
        if (!$esActualizacion) {
            if (empty($data['password'])) {
                $errores['password'] = 'El password es obligatorio';
            } elseif (strlen($data['password']) < 6) {
                $errores['password'] = 'El password debe tener al menos 6 caracteres';
            }
        }
        if (isset($data['rol'])) {
            if (!in_array($data['rol'], ['admin', 'usuario'])) {
                $errores['rol'] = 'El rol debe ser "admin" o "usuario"';
            }
        }
        return $errores;
    }

    public function verificarCredenciales(string $username, string $password): ?Usuario
    {
        $usuario = $this->usuarioDao->findByUsername($username);
        if (!$usuario) {
            return null;
        }
        if (!$usuario->isActivo()) {
            return null;
        }
        if (password_verify($password, $usuario->getPassword_hash())) {
            return $usuario;
        }
        return null;
    }
}