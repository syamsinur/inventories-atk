<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('master_items_id')
                ->constrained(table: 'master_items', indexName: 'fk_items_master_items_id')
                ->restrictOnDelete();
            $table->unsignedInteger('stock')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique('master_items_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
