<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoliticaCancelacion extends Model
{
    use HasFactory;

    protected $table = 'catalogo_politicas_cancelacion';

    protected $primaryKey = 'id_politica_cancelacion';

    public $timestamps = true;

    protected $fillable = [
        'nombre',
        'dias_anticipacion_minimos',
        'porcentaje_reembolso',
        'descripcion',
        'estado',
    ];

    protected $casts = [
        'dias_anticipacion_minimos' => 'integer',
        'porcentaje_reembolso' => 'integer',
    ];
}
