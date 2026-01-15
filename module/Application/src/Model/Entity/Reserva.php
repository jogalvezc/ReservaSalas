<?php

declare(strict_types=1);

namespace Application\Model\Entity;

/**
 * Entidad Reserva (Dominio)
 */
class Reserva
{
    // ===== CAMPOS DE TABLA =====
    private ?int $id_reserva = null;
    private string $fecha;        // YYYY-MM-DD
    private string $hora_inicio;  // HH:MM:SS
    private string $hora_fin;     // HH:MM:SS
    private ?string $created_at = null;

    // ===== RELACIONES =====
    private Usuario $usuario;
    private Sala $sala;

    // ================= GETTERS =================

    public function getIdReserva(): ?int
    {
        return $this->id_reserva;
    }

    public function getFecha(): string
    {
        return $this->fecha;
    }

    public function getHoraInicio(): string
    {
        return $this->hora_inicio;
    }

    public function getHoraFin(): string
    {
        return $this->hora_fin;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function getUsuario(): Usuario
    {
        return $this->usuario;
    }

    public function getSala(): Sala
    {
        return $this->sala;
    }

    // ================= SETTERS =================

    public function setIdReserva(?int $id_reserva): self
    {
        $this->id_reserva = $id_reserva;
        return $this;
    }

    public function setFecha(string $fecha): self
    {
        $this->fecha = $fecha;
        return $this;
    }

    public function setHoraInicio(string $hora_inicio): self
    {
        $this->hora_inicio = $hora_inicio;
        return $this;
    }

    public function setHoraFin(string $hora_fin): self
    {
        $this->hora_fin = $hora_fin;
        return $this;
    }

    public function setCreatedAt(?string $created_at): self
    {
        $this->created_at = $created_at;
        return $this;
    }

    public function setUsuario(Usuario $usuario): self
    {
        $this->usuario = $usuario;
        return $this;
    }

    public function setSala(Sala $sala): self
    {
        $this->sala = $sala;
        return $this;
    }

    // ================= UTILIDADES =================

    /**
     * Array para API / JSON
     */
    public function toArray(): array
    {
        return [
            'id_reserva'  => $this->id_reserva,
            'fecha'       => $this->fecha,
            'hora_inicio' => $this->hora_inicio,
            'hora_fin'    => $this->hora_fin,
            'created_at'  => $this->created_at,
            'usuario'     => $this->usuario->toArray(),
            'sala'        => $this->sala->toArray(),
        ];
    }

}


