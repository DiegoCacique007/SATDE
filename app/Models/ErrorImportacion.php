<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ErrorImportacion extends Model
{
    protected $table = 'errores_importacion';

    protected $fillable = ['importacion_id', 'fila', 'columna', 'mensaje'];
}
