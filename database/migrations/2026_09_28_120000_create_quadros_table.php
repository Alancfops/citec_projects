<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quadros', function (Blueprint $table) {
            $table->id();
            $table->string('semestre')->unique();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE quadros ADD CONSTRAINT quadros_semestre_formato CHECK (semestre ~ '^[0-9]{4}\\.[12]$')");
    }

    public function down(): void
    {
        Schema::dropIfExists('quadros');
    }
};
