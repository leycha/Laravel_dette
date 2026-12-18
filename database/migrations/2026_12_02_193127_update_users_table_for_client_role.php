<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('prenom')->nullable(false)->change();

            $table->string('role')->change();
        });
    }

    public function down(): void
    {
        // Retour à l'ancien état
        Schema::table('users', function (Blueprint $table) {
            $table->string('prenom')->nullable()->change();
        });
    }
};