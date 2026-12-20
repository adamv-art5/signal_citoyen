<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::create('signalements', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
        $table->foreignId('categorie_id')->constrained('categories')->onDelete('restrict');
       
        $table->string('titre');
        $table->text('description');
        $table->string('adresse');
        $table->string('photo_path')->nullable();
        $table->enum('statut', ['en_attente','en_cours','resolu','rejete'])->default('en_attente');
        $table->enum('priorite', ['basse','moyenne','haute'])->default('moyenne');
        $table->text('motif_rejet')->nullable();
       
        $table->timestamp('resolved_at')->nullable();
        $table->timestamp('valide_at')->nullable();
        $table->timestamps();
    });
}

public function down(): void
{
    Schema::dropIfExists('signalements');   
}};  