<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Factura extends Model
{
    use HasFactory;

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'pagada' => 'Pagada',
        'anulada' => 'Anulada',
    ];

    protected $fillable = ['user_id', 'numero', 'cliente_id', 'fecha', 'vencimiento', 'estado', 'notas'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'vencimiento' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(FacturaLinea::class);
    }

    /** Base imponible: suma de cantidad × precio de todas las líneas. */
    public function subtotal(): float
    {
        return round($this->lineas->sum(fn (FacturaLinea $linea) => $linea->importe()), 2);
    }

    /**
     * IVA agrupado por tipo: [21 => [base, cuota], 10 => [...]].
     * Cada línea tiene su propio % de IVA (21, 10, 4 o 0).
     *
     * @return array<string, array{base: float, cuota: float}>
     */
    public function desgloseIva(): array
    {
        return $this->lineas
            ->groupBy(fn (FacturaLinea $l) => rtrim(rtrim(number_format((float) $l->iva, 2, '.', ''), '0'), '.'))
            ->sortKeysDesc()
            ->map(function ($lineas, $tipo) {
                $base = round($lineas->sum(fn (FacturaLinea $l) => $l->importe()), 2);

                return ['base' => $base, 'cuota' => round($base * (float) $tipo / 100, 2)];
            })
            ->all();
    }

    public function impuesto(): float
    {
        return round(array_sum(array_column($this->desgloseIva(), 'cuota')), 2);
    }

    public function total(): float
    {
        return round($this->subtotal() + $this->impuesto(), 2);
    }

    public function estadoTexto(): string
    {
        return self::ESTADOS[$this->estado] ?? ucfirst($this->estado);
    }

    /** Siguiente número correlativo del año: F-2026-0001, F-2026-0002... */
    public static function siguienteNumero(?int $anio = null): string
    {
        $anio ??= (int) now()->format('Y');
        $prefijo = "F-{$anio}-";

        $ultimo = static::where('numero', 'like', $prefijo.'%')->orderByDesc('numero')->value('numero');
        $siguiente = $ultimo ? ((int) substr($ultimo, strlen($prefijo))) + 1 : 1;

        return $prefijo.str_pad((string) $siguiente, 4, '0', STR_PAD_LEFT);
    }

    /** Filtros comunes del listado y del reporte PDF. */
    /** Facturas que puede ver el usuario: todas si es admin, las suyas si no. */
    public function scopeVisiblesPara(Builder $query, User $user): Builder
    {
        return $user->is_admin ? $query : $query->where('user_id', $user->id);
    }

    public function scopeFiltrar(Builder $query, array $filtros): Builder
    {
        return $query
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['cliente_id'] ?? null, fn ($q, $id) => $q->where('cliente_id', $id))
            ->when($filtros['desde'] ?? null, fn ($q, $desde) => $q->whereDate('fecha', '>=', $desde))
            ->when($filtros['hasta'] ?? null, fn ($q, $hasta) => $q->whereDate('fecha', '<=', $hasta))
            ->when($filtros['buscar'] ?? null, function ($q, $texto) {
                $q->where(function ($q) use ($texto) {
                    $q->where('numero', 'like', "%{$texto}%")
                        ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$texto}%"));
                });
            });
    }
}
