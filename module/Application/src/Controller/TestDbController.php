<?php

declare(strict_types=1);

namespace Application\Controller;

use Laminas\Db\Adapter\Adapter;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\JsonModel;

class TestDbController extends AbstractActionController
{
    private Adapter $dbAdapter;

    public function __construct(Adapter $dbAdapter)
    {
        $this->dbAdapter = $dbAdapter;
    }

    public function indexAction()
    {
        try {
            $sql    = 'SELECT * FROM usuarios';
            $result = $this->dbAdapter->query($sql)->execute();

            $usuarios = [];

            foreach ($result as $row) {
                $usuarios[] = $row;
            }

            return new JsonModel([
                'status' => 'OK',
                'total'  => count($usuarios),
                'data'   => $usuarios,
            ]);

        } catch (\Throwable $e) {
            return new JsonModel([
                'status'  => 'ERROR',
                'message' => $e->getMessage(),
            ]);
        }
    }
}
