<?php

namespace Application\Model\Entity;

class Sala
{
    public ?int $id_sala;
    public ?string $nombre;
    public ?int $capacidad;
    public ?int $activa;

    public function __construct( ?int $id_sala = null, ?string $nombre = null, ?int $capacidad = null, ?int $activa = null
    ){
        $this->id_sala = $id_sala;
        $this->nombre = $nombre;
        $this->capacidad = $capacidad;
        $this->activa = $activa;
    }

}