<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Desde 10/11/2026 as contas fora da CITEC entram só pelo SSO: são criadas sem senha, e quem sai da CITEC
// perde a que tinha.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('password')->nullable()->change();
        });
    }

    // Só volta se toda conta tiver senha.
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->string('password')->nullable(false)->change();
        });
    }
};
