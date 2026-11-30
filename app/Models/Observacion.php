<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Observación etiquetada de una plantación (acta 26-nov #4).
 * Las etiquetas son FIJAS (no un catálogo editable) porque el IDC las interpreta por su clave.
 */
class Observacion extends Model
{
    use Auditable;

    public const ETIQUETAS = [
        'inicio_cosecha' => 'Inicio de nueva cosecha',
        'terminacion_cosecha' => 'Terminación de cosecha',
        'problema_siembra' => 'Problemas en la siembra',
        'otra' => 'Otra',
    ];

    protected $table = 'observaciones';
    protected $fillable = ['plantacion_id', 'fecha', 'etiqueta', 'texto', 'registrado_por'];
    protected $casts = ['fecha' => 'date'];

    public function plantacion() { return $this->belongsTo(Plantacion::class); }
    public function registrador() { return $this->belongsTo(User::class, 'registrado_por'); }
}
