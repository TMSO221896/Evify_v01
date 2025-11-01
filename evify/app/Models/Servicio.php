<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Servicio extends Model
{
    protected $table = 'servicios';
    protected $primaryKey = 'id_servicio';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $casts = [
        'precio' => 'decimal:2',
        'calificacion' => 'float',
        'total_reservas' => 'integer',
    ];

    protected $fillable = [
        'id_servicio',
        'fk_id_categoria',
        'fk_id_user',
        'fk_id_perfil_proveedor',
        'nombre',
        'descripcion',
        'estado',
        'tipo_cotizacion',
        'precio',
        'anticipacion_valor',
        'anticipacion_unidad',
        'recuperacion_valor',
        'recuperacion_unidad',
        'eventos_simultaneos',
        'incluye_transporte',
        'invitados_min',
        'invitados_max',
        'duracion_fija_horas',
        'duracion_min_horas',
        'duracion_max_horas',
        'calificacion',
        'total_reservas',
    ];

    public function proveedor()
    {
        return $this->belongsTo(User::class, 'fk_id_user');
    }

    public function proveedorPerfil()
    {
        return $this->belongsTo(\App\Models\PerfilesProveedor::class, 'fk_id_perfil_proveedor', 'id');
    }

    public function categoria()
    {
        return $this->belongsTo(\App\Models\Categoria::class, 'fk_id_categoria', 'id_categoria');
    }

    public function imagenes()
    {
        return $this->hasMany(\App\Models\ImagenServicio::class, 'fk_id_servicio', 'id_servicio')
            ->orderBy('orden')
            ->orderBy('id_imagen');
    }

    public function zonasCobertura()
    {
        return $this->hasMany(\App\Models\ZonaCoberturaServicio::class, 'fk_id_servicio', 'id_servicio');
    }
}
