<?php

declare(strict_types=1);

namespace Application\Controller\Api;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class ReservaViewController extends AbstractActionController
{
    public function indexAction()
    {
        // solo renderiza la vista
        return new ViewModel();
    }
}