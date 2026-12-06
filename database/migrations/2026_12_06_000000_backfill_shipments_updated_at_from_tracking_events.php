<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Shipments that were bulk-created (demo data) all share one "updated_at". Set it to the time of their
     * last tracking event. Only rows that were never modified afterwards (updated_at = created_at) are touched.
     */
    public function up(): void
    {
        $rows = DB::table('shipments')
            ->whereColumn('updated_at', 'created_at')
            ->get(['id']);

        foreach ($rows as $row) {
            $last = DB::table('tracking_events')->where('shipment_id', $row->id)->max('occurred_at');
            if ($last) {
                DB::table('shipments')->where('id', $row->id)->update(['updated_at' => $last]);
            }
        }
    }

    public function down(): void
    {
        // Data backfill only; nothing to undo.
    }
};
