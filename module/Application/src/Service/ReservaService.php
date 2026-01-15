<?php

declare(strict_types=1);

namespace Application\Service;

use Application\Model\Dao\ReservaDao;
use Application\Model\Dao\SalaDao;
use Application\Model\Dao\UsuarioDao;
use Application\Model\Entity\Reserva;


class ReservaService
{
    private ReservaDao $reservaDao;
    private SalaDao $salaDao;
    private UsuarioDao $usuarioDao;

    public function __construct(ReservaDao $reservaDao, SalaDao $salaDao, UsuarioDao $usuarioDao)
    {
        $this->reservaDao = $reservaDao;
        $this->salaDao = $salaDao;
        $this->usuarioDao = $usuarioDao;
    }

    public function getAllReservas(): array
    {
        $reservas = $this->reservaDao->findAll();
        return array_map(fn($r) => $r->toArray(), $reservas);
    }

    public function getReservaById(int $id): ?array
    {
        $reserva = $this->reservaDao->findById($id);
        return $reserva ? $reserva->toArray() : null;
    }

}