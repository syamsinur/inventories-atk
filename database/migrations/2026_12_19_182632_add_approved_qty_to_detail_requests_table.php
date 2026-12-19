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
        Schema::table('detail_requests', function (Blueprint $table) {
            $table->unsignedInteger('approved_qty')->nullable()->after('qty');
        });

        // Backfill data permintaan yang sudah berstatus approved agar jumlah disetujui terisi penuh.
        DB::table('detail_requests')
            ->join('request_items', 'detail_requests.request_id', '=', 'request_items.id')
            ->where('request_items.status', 'approved')
            ->whereNull('detail_requests.approved_qty')
            ->update([
                'detail_requests.approved_qty' => DB::raw('detail_requests.qty'),
            ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('detail_requests', function (Blueprint $table) {
            $table->dropColumn('approved_qty');
        });
    }
};
