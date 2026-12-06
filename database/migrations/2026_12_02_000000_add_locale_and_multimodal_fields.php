<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'locale')) {
                $table->string('locale', 10)->nullable()->after('role');
            }
        });

        Schema::table('carriers', function (Blueprint $table) {
            if (! Schema::hasColumn('carriers', 'transport_mode')) {
                $table->string('transport_mode', 20)->nullable()->after('code');
            }
        });

        Schema::table('locations', function (Blueprint $table) {
            if (! Schema::hasColumn('locations', 'transport_mode')) {
                $table->string('transport_mode', 20)->nullable()->after('type');
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'shipment_type')) {
                $table->string('shipment_type', 20)->default('SINGLE')->after('transport_mode');
            }
        });

        Schema::table('shipment_legs', function (Blueprint $table) {
            if (! Schema::hasColumn('shipment_legs', 'carrier_id')) {
                $table->foreignId('carrier_id')->nullable()->after('transport_mode')->constrained('carriers')->nullOnDelete();
            }
            if (! Schema::hasColumn('shipment_legs', 'expected_departure_at')) {
                $table->dateTime('expected_departure_at')->nullable()->after('carrier_id');
            }
            if (! Schema::hasColumn('shipment_legs', 'expected_arrival_at')) {
                $table->dateTime('expected_arrival_at')->nullable()->after('expected_departure_at');
            }
            if (! Schema::hasColumn('shipment_legs', 'vehicle_number')) {
                $table->string('vehicle_number', 100)->nullable()->after('expected_arrival_at');
            }
            if (! Schema::hasColumn('shipment_legs', 'document_number')) {
                $table->string('document_number', 100)->nullable()->after('vehicle_number');
            }
            if (! Schema::hasColumn('shipment_legs', 'status')) {
                $table->string('status', 30)->default('PENDING')->after('document_number');
            }
        });

        DB::table('shipments')
            ->where('transport_mode', 'MIXED')
            ->update(['shipment_type' => 'MULTIMODAL']);
    }

    public function down(): void
    {
        Schema::table('shipment_legs', function (Blueprint $table) {
            if (Schema::hasColumn('shipment_legs', 'carrier_id')) {
                $table->dropForeign(['carrier_id']);
                $table->dropColumn('carrier_id');
            }
            foreach (['expected_departure_at', 'expected_arrival_at', 'vehicle_number', 'document_number', 'status'] as $col) {
                if (Schema::hasColumn('shipment_legs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'shipment_type')) {
                $table->dropColumn('shipment_type');
            }
        });

        Schema::table('locations', function (Blueprint $table) {
            if (Schema::hasColumn('locations', 'transport_mode')) {
                $table->dropColumn('transport_mode');
            }
        });

        Schema::table('carriers', function (Blueprint $table) {
            if (Schema::hasColumn('carriers', 'transport_mode')) {
                $table->dropColumn('transport_mode');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'locale')) {
                $table->dropColumn('locale');
            }
        });
    }
};
