<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notificacion extends Model
{
    protected $table = 'notificaciones';
    protected $primaryKey = 'id_notificacion';
    public $incrementing = true;
    protected $fillable = ['fk_id_user','fk_origen','rol_origen','tipo','mensaje','url_destino','leido','contador','datos'];
    protected $casts = [ 'leido' => 'boolean', 'contador' => 'integer', 'datos' => 'array' ];

    public function origenUser()
    {
        return $this->belongsTo(User::class, 'fk_origen');
    }
}
