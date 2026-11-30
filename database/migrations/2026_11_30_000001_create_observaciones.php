<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Observaciones etiquetadas por plantación (acta 26-nov #4). La etiqueta permite que el IDC
 * las interprete: «inicio de nueva cosecha» abre un ciclo, «terminación de cosecha» lo cierra,
 * «problemas en la siembra» se muestra junto al indicador.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('observaciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plantacion_id')->constrained('plantaciones')->cascadeOnDelete();
            $t->date('fecha');
            $t->string('etiqueta', 40);   // valores en App\Models\Observacion::ETIQUETAS
            $t->text('texto');
            $t->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['plantacion_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('observaciones');
    }
};
