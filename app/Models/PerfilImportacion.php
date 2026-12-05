<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerfilImportacion extends Model
{
    protected $table = 'perfiles_importacion';

    protected $fillable = ['nombre', 'mapeo', 'user_id'];

    protected function casts(): array
    {
        return ['mapeo' => 'array'];
    }
}
