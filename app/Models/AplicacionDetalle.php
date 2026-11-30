<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/** Un producto de una aplicación con su dosis estructurada (cantidad + unidad + base). */
class AplicacionDetalle extends Model
{
    use Auditable;

    public const UNIDADES = ['g' => 'g', 'ml' => 'ml', 'kg' => 'kg', 'l' => 'L'];
    public const BASES = ['por_volumen_mezcla' => 'En litros de mezcla', 'por_planta' => 'Por planta'];

    protected $table = 'aplicacion_detalles';
    protected $fillable = ['aplicacion_id', 'insumo_id', 'dosis_cantidad', 'dosis_unidad', 'base_tipo', 'base_valor', 'dosis_texto_original'];
    protected $casts = ['dosis_cantidad' => 'float', 'base_valor' => 'float'];

    public function aplicacion() { return $this->belongsTo(Aplicacion::class); }
    public function insumo() { return $this->belongsTo(Insumo::class); }

    /** Dosis legible, p. ej. «200 g en 100 L de mezcla» o «5 ml por planta». */
    public function getDosisTextoAttribute(): string
    {
        $num = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
        $base = $this->base_tipo === 'por_planta' ? 'por planta' : 'en '.$num($this->base_valor).' L de mezcla';

        return $num($this->dosis_cantidad).' '.(self::UNIDADES[$this->dosis_unidad] ?? $this->dosis_unidad).' '.$base;
    }
}
