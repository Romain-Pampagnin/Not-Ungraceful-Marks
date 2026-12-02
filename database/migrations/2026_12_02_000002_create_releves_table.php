<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un relevé = un PDF importé (un étudiant, une année, un semestre)
        Schema::create('releves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('etudiant_id')->constrained()->cascadeOnDelete();
            $table->string('annee', 16);      // 2026/2027
            $table->string('semestre', 8);    // S3
            $table->string('parcours', 16);   // A
            $table->string('fichier');        // chemin du PDF dans Seafile
            $table->string('empreinte', 64)->nullable(); // change quand le PDF change
            $table->timestamp('importe_le')->nullable();
            $table->timestamps();

            $table->unique(['etudiant_id', 'annee', 'semestre']);
            $table->index('fichier');
            $table->index(['annee', 'semestre', 'parcours']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('releves');
    }
};
