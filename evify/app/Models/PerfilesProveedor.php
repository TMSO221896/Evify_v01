<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerfilesProveedor extends Model
{
    protected $table = 'perfiles_proveedor';
    protected $fillable = [
        'user_id', 'empresa', 'anios_experiencia', 'contacto_telefono', 'descripcion',
        'estado_verificacion', 'fecha_verificacion', 'foto_empresa', 'sitio_web', 'latitud', 'longitud', 'direccion',
        'fk_id_politica_pago', 'fk_id_politica_cancelacion'
    ];
}
