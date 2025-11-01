<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PoliticaPago extends Model
{
    use HasFactory;

    protected $table = 'catalogo_politicas_pago';

    protected $primaryKey = 'id_politica_pago';

    public $timestamps = true;

    protected $fillable = [
        'nombre',
        'descripcion',
        'estado',
    ];
}
