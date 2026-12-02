<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('releve_id')->constrained()->cascadeOnDelete();
            $table->foreignId('element_id')->constrained()->cascadeOnDelete();
            $table->decimal('valeur', 6, 3)->nullable(); // null : pas de note (attente, ABJ…)
            $table->string('statut', 32);                // note | incomplet | ABI | ABJ | En attente…
            $table->unsignedSmallInteger('rang')->nullable();     // rang officiel ZGestion
            $table->unsignedSmallInteger('effectif')->nullable(); // nb d'étudiants classés
            $table->timestamps();

            $table->unique(['releve_id', 'element_id']);
            $table->index(['element_id', 'valeur']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notes');
    }
};
