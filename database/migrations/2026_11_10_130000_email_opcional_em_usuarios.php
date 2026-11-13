<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Desde 10/11/2026 só a CITEC entra com email e senha; as outras contas entram pelo SSO e o email delas é
// um contato opcional. O índice único de lower(email) continua (vários nulos convivem nele).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('email', 160)->nullable()->change();
        });
    }

    // Só volta se toda conta tiver email.
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('email', 160)->nullable(false)->change();
        });
    }
};
