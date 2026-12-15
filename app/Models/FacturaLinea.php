<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacturaLinea extends Model
{
    /** Tipos de IVA disponibles en el formulario. */
    public const TIPOS_IVA = [21, 10, 4, 0];

    protected $table = 'factura_lineas';

    protected $fillable = ['descripcion', 'cantidad', 'precio', 'iva'];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:2',
            'precio' => 'decimal:2',
            'iva' => 'decimal:2',
        ];
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class);
    }

    public function importe(): float
    {
        return round((float) $this->cantidad * (float) $this->precio, 2);
    }
}
