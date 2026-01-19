<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\UsuarioDao;
use Application\Model\Entity\Usuario;
use Laminas\Session\Container;

class AuthService
{
    private UsuarioDao $usuarioDao;
    private Container $session;

    public function __construct(UsuarioDao $usuarioDao)
    {
        $this->usuarioDao = $usuarioDao;
        $this->session = new Container('auth');
    }

    /**
     * Iniciar sesión con username y password
     */
    public function login(string $username, string $password): array
    {
        // Buscar usuario por username
        $usuario = $this->usuarioDao->findByUsername($username);

        if (!$usuario) {
            return [
                'success' => false,
                'message' => 'Usuario no encontrado'
            ];
        }

        // Verificar password
        if (!password_verify($password, $usuario->getPassword_hash())) {
            return [
                'success' => false,
                'message' => 'Contraseña incorrecta'
            ];
        }

        // Guardar datos del usuario en sesión
        $this->session->id_usuario = $usuario->getId_usuario();
        $this->session->username = $usuario->getUsername();
        $this->session->rol = $usuario->getRol();

        return [
            'success' => true,
            'message' => 'Sesión iniciada correctamente',
            'data' => [
                'id_usuario' => $usuario->getId_usuario(),
                'username' => $usuario->getUsername(),
                'rol' => $usuario->getRol()
            ]
        ];
    }

    /**
     * Cerrar sesión
     */
    public function logout(): array
    {
        $this->session->getManager()->destroy();

        return [
            'success' => true,
            'message' => 'Sesión cerrada correctamente'
        ];
    }

    /**
     * Verificar si hay una sesión activa
     */
    public function isAuthenticated(): bool
    {
        return isset($this->session->id_usuario);
    }

    /**
     * Obtener el usuario actual de la sesión
     */
    public function getCurrentUser(): ?Usuario
    {
        if (!$this->isAuthenticated()) {
            return null;
        }

        return $this->usuarioDao->findById($this->session->id_usuario);
    }

    /**
     * Verificar si el usuario actual es administrador
     */
    public function isAdmin(): bool
    {
        return $this->isAuthenticated() && $this->session->rol === 'admin';
    }

    /**
     * Obtener datos del usuario actual (sin entidad completa)
     */
    public function getCurrentUserData(): ?array
    {
        if (!$this->isAuthenticated()) {
            return null;
        }

        return [
            'id_usuario' => $this->session->id_usuario,
            'username' => $this->session->username,
            'rol' => $this->session->rol
        ];
    }
}
