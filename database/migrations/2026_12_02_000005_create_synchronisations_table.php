<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Journal des passages sur Seafile
        Schema::create('synchronisations', function (Blueprint $table) {
            $table->id();
            $table->timestamp('debut');
            $table->timestamp('fin')->nullable();
            $table->string('statut', 16)->default('en_cours'); // en_cours | ok | partiel | echec
            $table->unsignedInteger('fichiers_vus')->default(0);
            $table->unsignedInteger('importes')->default(0);
            $table->unsignedInteger('inchanges')->default(0);
            $table->json('erreurs')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('synchronisations');
    }
};
