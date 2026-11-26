<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Insumo extends Model
{
    use HasFactory;

    protected $table = 'insumos';

    protected $fillable = [
        'id_mantenimiento',
        'documento_tecnico',
        'descripcion',
        'costo',
        'estado',
        'fecha_registro',
    ];

    public function pagos(): HasMany
    {
        return $this->hasMany(PagoInsumo::class, 'insumo_id');
    }
}
