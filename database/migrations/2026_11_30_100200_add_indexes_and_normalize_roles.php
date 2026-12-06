<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Older revisions of the code used the role value "administrator"; the canonical value is "admin".
        DB::table('users')->where('role', 'administrator')->update(['role' => 'admin']);

        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasIndex('shipments', ['expected_arrival_at'])) {
                $table->index('expected_arrival_at');
            }
            if (!Schema::hasIndex('shipments', ['customer_id'])) {
                $table->index('customer_id');
            }
        });

        Schema::table('shipment_exceptions', function (Blueprint $table) {
            if (!Schema::hasIndex('shipment_exceptions', ['status'])) {
                $table->index('status');
            }
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            if (!Schema::hasIndex('audit_logs', ['action'])) {
                $table->index('action');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasIndex('shipments', ['expected_arrival_at'])) $table->dropIndex(['expected_arrival_at']);
            if (Schema::hasIndex('shipments', ['customer_id'])) $table->dropIndex(['customer_id']);
        });
        Schema::table('shipment_exceptions', function (Blueprint $table) {
            if (Schema::hasIndex('shipment_exceptions', ['status'])) $table->dropIndex(['status']);
        });
        Schema::table('audit_logs', function (Blueprint $table) {
            if (Schema::hasIndex('audit_logs', ['action'])) $table->dropIndex(['action']);
        });
    }
};
