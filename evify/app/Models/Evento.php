<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evento extends Model
{
    use HasFactory;

    protected $table = 'evento';
    protected $primaryKey = 'id_evento';
    public $incrementing = false; // primary key will be a string we generate
    protected $keyType = 'string';
    public $timestamps = true;

    protected $fillable = [
        'id_evento',
        'fk_id_user',
        'nombre_evento',
        'descripcion',
        'fecha_evento',
        'hora_evento',
        'latitud_evento',
        'longitud_evento',
        'direccion',
        'estado',
        'ruta_imagen'
    ];

    // If you want a relationship to the User model
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'fk_id_user');
    }
}
