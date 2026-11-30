<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class EventoFitosanitario extends Model
{
    use Auditable;

    public const NIVELES = ['bajo' => 'Bajo', 'medio' => 'Medio', 'alto' => 'Alto'];

    protected $table = 'eventos_fitosanitarios';
    protected $fillable = ['plantacion_id', 'plaga_enfermedad_id', 'fecha_evento', 'nivel_afectacion', 'descripcion', 'registrado_por'];
    protected $casts = ['fecha_evento' => 'date'];

    public function plantacion() { return $this->belongsTo(Plantacion::class); }
    public function plaga() { return $this->belongsTo(PlagaEnfermedad::class, 'plaga_enfermedad_id'); }
    public function aplicaciones() { return $this->hasMany(Aplicacion::class, 'evento_fitosanitario_id'); }
    public function registrador() { return $this->belongsTo(User::class, 'registrado_por'); }

    /** Texto corto para listas y selects: «12/03/2026 · Pulgón (alto)». */
    public function getResumenAttribute(): string
    {
        return $this->fecha_evento->format('d/m/Y').' · '.$this->plaga?->nombre.($this->nivel_afectacion ? ' ('.$this->nivel_afectacion.')' : '');
    }
}
