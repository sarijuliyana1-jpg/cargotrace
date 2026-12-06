<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Additive compatibility migration: existing operational records are preserved. */
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            if (!Schema::hasColumn('locations', 'address')) $table->string('address')->nullable();
            if (!Schema::hasColumn('locations', 'type')) $table->string('type')->default('PORT');
        });
        Schema::table('shipments', function (Blueprint $table) {
            if (!Schema::hasColumn('shipments', 'description')) $table->text('description')->nullable();
        });
        Schema::table('carriers', function (Blueprint $table) {
            if (!Schema::hasColumn('carriers', 'phone')) $table->string('phone')->nullable();
            if (!Schema::hasColumn('carriers', 'website')) $table->string('website')->nullable();
            if (!Schema::hasColumn('carriers', 'is_active')) $table->boolean('is_active')->default(true);
        });
        Schema::table('tracking_events', function (Blueprint $table) {
            if (!Schema::hasColumn('tracking_events', 'event_type')) $table->string('event_type')->default('LOCATION_UPDATE');
        });
    }

    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            if (Schema::hasColumn('tracking_events', 'event_type')) $table->dropColumn('event_type');
        });
        Schema::table('carriers', function (Blueprint $table) {
            foreach (['phone', 'website', 'is_active'] as $column) if (Schema::hasColumn('carriers', $column)) $table->dropColumn($column);
        });
        Schema::table('shipments', function (Blueprint $table) {
            if (Schema::hasColumn('shipments', 'description')) $table->dropColumn('description');
        });
        Schema::table('locations', function (Blueprint $table) {
            foreach (['address', 'type'] as $column) if (Schema::hasColumn('locations', $column)) $table->dropColumn($column);
        });
    }
};
