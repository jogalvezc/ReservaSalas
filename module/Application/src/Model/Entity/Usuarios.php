<?php


use Application\Model\Entity;

class usuarios
{
    public ?int $id_usuario;
    public string $username;
    public string $password_hash;
    public string $rol;
    public bool $activo;
    public ?string $created_at;   

    public function __construct( ?int $id_usuario = null, string $username = '', string $password_hash = '', string $rol = 'usuario', bool $activo = true, ?string $created_at = null
    ){
        $this->id_usuario = $id_usuario;
        $this->username = $username;
        $this->password_hash = $password_hash;
        $this->rol = $rol;
        $this->activo = $activo;
        $this->created_at = $created_at;
    }
}