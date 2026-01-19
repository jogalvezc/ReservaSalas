<?php

declare(strict_types=1);

namespace Application\Controller;

use Application\Service\AuthService;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class IndexController extends AbstractActionController
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function indexAction()
    {
        // Verificar si el usuario está autenticado
        if (!$this->authService->isAuthenticated()) {
            return $this->redirect()->toRoute('login');
        }

        // Obtener datos del usuario actual
        $usuario = $this->authService->getCurrentUser();

        return new ViewModel([
            'userName' => $usuario->getUsername(),
            'userRole' => $usuario->getRol(),
            'isAdmin' => $this->authService->isAdmin()
        ]);
    }

    public function loginAction()
    {
        // Si ya está autenticado, redirigir al index
        if ($this->authService->isAuthenticated()) {
            return $this->redirect()->toRoute('home');
        }

        // Deshabilitar el layout para la página de login
        $viewModel = new ViewModel();
        $viewModel->setTerminal(true);

        return $viewModel;
    }
}
