<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Hidden(['contrasena_hash'])]
class CuentaUsuario extends Authenticatable
{
    protected $table = 'cuenta_usuario';

    protected $primaryKey = 'id_usuario';

    public const CREATED_AT = 'fecha_registro';

    public const UPDATED_AT = 'fecha_actualizacion';

    protected $authPasswordName = 'contrasena_hash';

    protected $rememberTokenName = '';

    protected function casts(): array
    {
        return [
            'contrasena_hash' => 'hashed',
            'correo_verificado' => 'boolean',
            'fecha_verificacion_correo' => 'datetime',
        ];
    }
}
