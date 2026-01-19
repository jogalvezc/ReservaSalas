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
    private ?string $fecha = null;        // YYYY-MM-DD (nullable para construcción)
    private ?string $hora_inicio = null;  // HH:MM:SS
    private ?string $hora_fin = null;     // HH:MM:SS
    private ?string $created_at = null;

    // ===== RELACIONES (NULLABLE para construcción progresiva) =====
    private ?Usuario $usuario = null;
    private ?Sala $sala = null;

    // ================= GETTERS =================

    public function getIdReserva(): ?int
    {
        return $this->id_reserva;
    }

    public function getFecha(): ?string
    {
        return $this->fecha;
    }

    public function getHoraInicio(): ?string
    {
        return $this->hora_inicio;
    }

    public function getHoraFin(): ?string
    {
        return $this->hora_fin;
    }

    public function getCreatedAt(): ?string
    {
        return $this->created_at;
    }

    public function getUsuario(): ?Usuario
    {
        return $this->usuario;
    }

    public function getSala(): ?Sala
    {
        return $this->sala;
    }

    // ================= SETTERS =================

    public function setIdReserva(?int $id_reserva): self
    {
        $this->id_reserva = $id_reserva;
        return $this;
    }

    public function setFecha(?string $fecha): self
    {
        $this->fecha = $fecha;
        return $this;
    }

    public function setHoraInicio(?string $hora_inicio): self
    {
        $this->hora_inicio = $hora_inicio;
        return $this;
    }

    public function setHoraFin(?string $hora_fin): self
    {
        $this->hora_fin = $hora_fin;
        return $this;
    }

    public function setCreatedAt(?string $created_at): self
    {
        $this->created_at = $created_at;
        return $this;
    }

    public function setUsuario(?Usuario $usuario): self
    {
        $this->usuario = $usuario;
        return $this;
    }

    public function setSala(?Sala $sala): self
    {
        $this->sala = $sala;
        return $this;
    }

    // ================= MÉTODOS DE UTILIDAD =================

    /**
     * Obtiene el ID del usuario (seguro)
     */
    public function getIdUsuario(): ?int
    {
        return $this->usuario ? $this->usuario->getId_usuario() : null;
    }

    /**
     * Obtiene el ID de la sala (seguro)
     */
    public function getIdSala(): ?int
    {
        return $this->sala ? $this->sala->getIdSala() : null;
    }

    /**
     * Verifica si la reserva está completa (tiene todos los datos necesarios)
     */
    public function isComplete(): bool
    {
        return $this->usuario !== null 
            && $this->sala !== null 
            && $this->fecha !== null
            && $this->hora_inicio !== null
            && $this->hora_fin !== null;
    }

    /**
     * Array para API / JSON
     */
    public function toArray(): array
    {
        return [
            'id_reserva' => $this->id_reserva,
            'fecha' => $this->fecha,
            'hora_inicio' => $this->hora_inicio,
            'hora_fin' => $this->hora_fin,
            'created_at' => $this->created_at,
            'usuario' => $this->usuario ? $this->usuario->toArray() : null,
            'sala' => $this->sala ? $this->sala->toArray() : null,
        ];
    }
}
