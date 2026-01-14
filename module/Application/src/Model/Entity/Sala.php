<?php

namespace Application\Model\Entity;

class Sala
{
    public ?int $id_sala= null;
    public ?string $nombre = null;
    public ?int $capacidad = null;
    public bool $activa = true;

    public function __construct( ?int $id_sala = null, ?string $nombre = null, ?int $capacidad = null, ?bool $activa = null
    ){
        $this->id_sala = $id_sala;
        $this->nombre = $nombre;
        $this->capacidad = $capacidad;
        $this->activa = $activa;
    }

    public function getIdSala(): ?int
    {
        return $this->id_sala;
    }

    public function getNombre(): ?string
    {
        return $this->nombre;
    }

    public function getCapacidad(): ?int
    {
        return $this->capacidad;
    }

    public function getActiva(): ?bool
    {
        return $this->activa;
    }

    public function setIdSala(?int $id_sala): self
    {
        $this->id_sala = $id_sala;
    }

    public function setNombre(?string $nombre): self
    {
        $this->nombre = $nombre;
    }

    public function setCapacidad(?int $capacidad): self
    {
        $this->capacidad = $capacidad;
    }

    public function setActiva(?bool $activa): self
    {
        $this->activa = $activa;
    }

    public function toArray(): array
    {
        return [
            'id_sala' => $this->id_sala,
            'nombre' => $this->nombre,
            'capacidad' => $this->capacidad,
            'activa' => $this->activa,
        ];
    }

    public static function fromArray(array $data): self
    {
        $sala = new self();
        if (isset($data['id_sala'])) {
            $sala->setIdSala((int)$data['id_sala']);
        }
        
        if (isset($data['nombre'])) {
            $sala->setNombre($data['nombre']);
        }
        
        if (isset($data['capacidad'])) {
            $sala->setCapacidad((int)$data['capacidad']);
        }
        
        if (isset($data['activa'])) {
            $sala->setActiva((bool)$data['activa']);
        }
        return $sala;
    }
}