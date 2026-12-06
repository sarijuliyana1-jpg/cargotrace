<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('transport_mode')->default('SEA');
        });

        Schema::create('shipment_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('leg_number');
            $table->foreignId('origin_location_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_location_id')->constrained('locations')->restrictOnDelete();
            $table->string('transport_mode')->default('SEA');
            $table->timestamps();

            $table->unique(['shipment_id', 'leg_number']);
        });

        Schema::table('tracking_events', function (Blueprint $table) {
            $table->foreignId('shipment_leg_id')->nullable()->constrained('shipment_legs')->nullOnDelete();
            $table->string('transport_mode')->default('SEA');
        });

        DB::table('shipments')
            ->select(['id', 'origin_location_id', 'destination_location_id', 'created_at', 'updated_at'])
            ->orderBy('id')
            ->chunkById(500, function ($shipments) {
                foreach ($shipments as $shipment) {
                    $legId = DB::table('shipment_legs')->insertGetId([
                        'shipment_id' => $shipment->id,
                        'leg_number' => 1,
                        'origin_location_id' => $shipment->origin_location_id,
                        'destination_location_id' => $shipment->destination_location_id,
                        'transport_mode' => 'SEA',
                        'created_at' => $shipment->created_at,
                        'updated_at' => $shipment->updated_at,
                    ]);

                    DB::table('tracking_events')
                        ->where('shipment_id', $shipment->id)
                        ->update(['shipment_leg_id' => $legId, 'transport_mode' => 'SEA']);
                }
            });
    }

    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->dropForeign(['shipment_leg_id']);
            $table->dropColumn(['shipment_leg_id', 'transport_mode']);
        });

        Schema::dropIfExists('shipment_legs');

        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('transport_mode');
        });
    }
};
