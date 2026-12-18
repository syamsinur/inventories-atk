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
        Schema::table('log_requests', function (Blueprint $table) {
            $table->string('item_name')->nullable()->after('item_id');
            $table->string('item_type')->nullable()->after('item_name');
            $table->string('item_unit')->nullable()->after('item_type');
        });

        // Isi snapshot untuk data log lama yang item_id-nya masih tersedia.
        DB::table('log_requests')
            ->whereNotNull('item_id')
            ->orderBy('id')
            ->chunkById(100, function ($logs): void {
                $itemIds = $logs->pluck('item_id')->unique()->all();

                $snapshots = DB::table('items')
                    ->join('master_items', 'items.master_items_id', '=', 'master_items.id')
                    ->whereIn('items.id', $itemIds)
                    ->get([
                        'items.id as item_id',
                        'master_items.name as item_name',
                        'master_items.type as item_type',
                        'master_items.unit as item_unit',
                    ])
                    ->keyBy('item_id');

                foreach ($logs as $log) {
                    $snapshot = $snapshots->get($log->item_id);

                    if ($snapshot === null) {
                        continue;
                    }

                    DB::table('log_requests')
                        ->where('id', $log->id)
                        ->update([
                            'item_name' => $snapshot->item_name,
                            'item_type' => $snapshot->item_type,
                            'item_unit' => $snapshot->item_unit,
                        ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('log_requests', function (Blueprint $table) {
            $table->dropColumn(['item_name', 'item_type', 'item_unit']);
        });
    }
};
