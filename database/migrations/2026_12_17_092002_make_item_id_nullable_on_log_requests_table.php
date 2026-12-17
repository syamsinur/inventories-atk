<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('log_requests', function (Blueprint $table): void {
            $table->dropForeign(['item_id']);
        });

        DB::statement('ALTER TABLE log_requests MODIFY item_id BIGINT UNSIGNED NULL');

        Schema::table('log_requests', function (Blueprint $table): void {
            $table->foreign('item_id')
                ->references('id')
                ->on('items')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('log_requests', function (Blueprint $table): void {
            $table->dropForeign(['item_id']);
        });

        DB::statement('ALTER TABLE log_requests MODIFY item_id BIGINT UNSIGNED NOT NULL');

        Schema::table('log_requests', function (Blueprint $table): void {
            $table->foreign('item_id')
                ->references('id')
                ->on('items')
                ->restrictOnDelete();
        });
    }
};
