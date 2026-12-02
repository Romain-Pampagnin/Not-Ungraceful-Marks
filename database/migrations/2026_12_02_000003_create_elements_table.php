<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ce qui est noté : UE, matière, sous-moyenne (Écrit, Oral…) ou évaluation
        Schema::create('elements', function (Blueprint $table) {
            $table->id();
            $table->string('annee', 16);
            $table->string('semestre', 8);
            $table->string('cle');            // « UE 3.2 », « D31 », « D31|Contrôle final »
            $table->string('type', 16);       // ue | matiere | sous_moyenne | evaluation
            $table->string('code', 32);       // UE 3.2, D31…
            $table->string('libelle');        // intitulé de la matière ou de l'épreuve
            $table->foreignId('parent_id')->nullable()->constrained('elements')->nullOnDelete();
            $table->decimal('coefficient', 6, 3)->nullable();
            $table->unsignedSmallInteger('ordre')->default(0); // ordre d'affichage du relevé
            $table->timestamps();

            $table->unique(['annee', 'semestre', 'cle']);
            $table->index(['annee', 'semestre', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('elements');
    }
};
