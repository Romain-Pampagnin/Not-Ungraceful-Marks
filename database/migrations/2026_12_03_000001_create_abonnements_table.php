<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adresses qui veulent être prévenues des nouvelles notes (une ligne = abonné)
        Schema::create('abonnements', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamps();
        });

        // Date à laquelle une note a été annoncée (null : pas encore publiée pour la promo)
        Schema::table('elements', function (Blueprint $table) {
            $table->timestamp('annoncee_le')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('elements', fn (Blueprint $table) => $table->dropColumn('annoncee_le'));
        Schema::dropIfExists('abonnements');
    }
};
