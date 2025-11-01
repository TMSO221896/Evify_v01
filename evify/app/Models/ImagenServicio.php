<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImagenServicio extends Model
{
    protected $table = 'imagenes_servicios';
    protected $primaryKey = 'id_imagen';

    protected $fillable = [
        'fk_id_servicio',
        'url_imagen',
        'descripcion',
        'orden',
    ];

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'fk_id_servicio', 'id_servicio');
    }
}
