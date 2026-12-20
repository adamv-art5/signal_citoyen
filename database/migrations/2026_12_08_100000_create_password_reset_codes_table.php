<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Table du "mot de passe oublié par code".
 * Une seule ligne par e-mail : le code (haché), le nombre d'essais, l'expiration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('password_reset_codes', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('code_hash');                  // le code est stocké haché, jamais en clair
            $table->unsignedTinyInteger('attempts')->default(0);  // essais ratés
            $table->timestamp('expires_at');              // le code expire après 10 minutes
            $table->timestamp('verified_at')->nullable(); // rempli quand le bon code est saisi
            $table->timestamps();                         // updated_at = date du dernier envoi
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_codes');
    }
};
