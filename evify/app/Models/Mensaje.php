<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mensaje extends Model
{
    protected $table = 'mensajes';
    protected $primaryKey = 'id_mensaje';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'fk_id_solicitud',
        'fk_id_emisor',
        'fk_id_receptor',
        'contenido',
        'leido',
        'rol',
    ];

    protected $casts = [
        'leido' => 'boolean',
    ];

    public function emisor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'fk_id_emisor', 'id');
    }

    public function receptor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'fk_id_receptor', 'id');
    }
}
