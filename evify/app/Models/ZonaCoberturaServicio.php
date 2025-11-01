<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZonaCoberturaServicio extends Model
{
    protected $table = 'zonas_cobertura_servicio';
    protected $primaryKey = 'id_zona';

    protected $fillable = [
        'fk_id_servicio',
        'direccion',
        'latitud',
        'longitud',
    ];

    protected $casts = [
        'latitud' => 'decimal:8',
        'longitud' => 'decimal:8',
    ];

    public function servicio()
    {
        return $this->belongsTo(Servicio::class, 'fk_id_servicio', 'id_servicio');
    }
}
