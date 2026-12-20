<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
       Schema::create('pieces_jointes', function (Blueprint $table) {
        $table->id();
        $table->foreignId('signalement_id')->constrained('signalements')->onDelete('cascade');
        $table->string('type');
        $table->string('fichier_path');
        $table->timestamps();
    });
    }

    public function down(): void
    {
        Schema::dropIfExists('pieces_jointes');
    }
};
