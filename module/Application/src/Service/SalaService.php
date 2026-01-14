<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\SalaDao;
use Application\Model\Entity\Sala;


class SalaService
{
    private SalaDao $salaDao;

    public function __construct(SalaDao $salaDao)
    {
        $this->salaDao = $salaDao;
    }

    public function getAllSalas(): array
    {
        $salas = $this->salaDao->findAll();
        return array_map(function($sala) {
            return $sala->toArray();
        }, $salas);
    }

    public function getSalaById(int $id): ?array
    {
        $sala = $this->salaDao->findById($id);
        if (!$sala) {
            return null;
        }
        return $sala->toArray();
    }
}