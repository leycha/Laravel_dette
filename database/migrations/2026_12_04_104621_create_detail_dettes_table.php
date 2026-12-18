<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detail_dettes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('dette_id')
                ->constrained('dettes')
                ->cascadeOnDelete();

            $table->foreignId('article_id')
                ->constrained('articles');

            $table->unsignedInteger('qte_vente');

            $table->decimal('prix_vente', 12, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_dettes');
    }
};