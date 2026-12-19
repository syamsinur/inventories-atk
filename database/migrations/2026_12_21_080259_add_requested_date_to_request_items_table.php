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
        Schema::table('request_items', function (Blueprint $table): void {
            $table->date('requested_date')->nullable()->after('user_id')->index();
        });

        // Backfill data permintaan lama menggunakan tanggal pengajuan (created_at).
        DB::table('request_items')
            ->whereNull('requested_date')
            ->update([
                'requested_date' => DB::raw('DATE(created_at)'),
            ]);

        Schema::table('request_items', function (Blueprint $table): void {
            $table->date('requested_date')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('request_items', function (Blueprint $table): void {
            $table->dropIndex(['requested_date']);
            $table->dropColumn('requested_date');
        });
    }
};
