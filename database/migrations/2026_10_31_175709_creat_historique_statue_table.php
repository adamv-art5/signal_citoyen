<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historique_statuts', function (Blueprint $table){
         $table->id();
         $table->timestamps();
         $table->foreignId('signalement_id')->constrained('signalements');
         $table->foreignId('user_id')->constrained('users');
         $table->string('nouveau_statut');
         $table->string('ancien_statut')->nullabele();
         $table->text('commentaire')->nullabele();
    });}

    public function down(): void
    {
        Schema::dropIfExists('historique_statuts');
    }
};
