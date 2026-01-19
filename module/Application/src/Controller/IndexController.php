<?php

declare(strict_types=1);

namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class IndexController extends AbstractActionController
{
    public function indexAction()
    {
        // Redirigir a la vista del calendario
        return $this->redirect()->toRoute('calendario');
    }
    
    public function calendarioAction()
    {
        // Esta es la vista principal del calendario
        // Aquí puedes agregar lógica para obtener el usuario de sesión
        
        $view = new ViewModel([
            'pageTitle' => 'Sistema de Reservas',
        ]);
        
        $view->setTemplate('application/index/calendario');
        
        return $view;
    }
}