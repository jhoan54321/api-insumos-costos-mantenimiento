<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PagoInsumo extends Model
{
    use HasFactory;

    protected $table = 'pagos_insumos';

    protected $fillable = [
        'insumo_id',
        'metodo_pago',
        'fecha_pago',
    ];

    public function insumo(): BelongsTo
    {
        return $this->belongsTo(Insumo::class, 'insumo_id');
    }
}
