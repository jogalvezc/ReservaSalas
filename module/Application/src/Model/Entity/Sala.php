<?php

namespace Application\Model\Entity;

class Sala
{
    public ?int $id_sala= null;
    public ?string $nombre = null;
    public ?int $capacidad = null;
    public bool $activa = true;

    //GETTERS    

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

    public function isActiva(): ?bool
    {
        return $this->activa;
    }

    //SETTERS

    public function setId_sala(?int $id_sala): self
    {
        $this->id_sala = $id_sala;
        return $this;
    }

    public function setNombre(?string $nombre): self
    {
        $this->nombre = $nombre;
        return $this;
    }

    public function setCapacidad(?int $capacidad): self
    {
        $this->capacidad = $capacidad;
        return $this;
    }

    public function setActiva(?bool $activa): self
    {
        $this->activa = $activa;
        return $this;
    }

    //METODOS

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
            $sala->setId_sala((int)$data['id_sala']);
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