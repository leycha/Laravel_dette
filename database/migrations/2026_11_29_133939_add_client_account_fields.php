<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('prenom')->nullable()->change();
        });

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');

        DB::statement("
            ALTER TABLE users
            ALTER COLUMN role TYPE VARCHAR(255)
            USING role::text
        ");
    }

    public function down(): void
    {
        // Le retour à l'ancienne contrainte nécessiterait
        // de supprimer d'abord les éventuels comptes Client.
    }
};