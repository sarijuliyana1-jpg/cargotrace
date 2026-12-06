<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            // Declared (insured) value of the cargo, informational only, with its ISO 4217 currency code.
            $table->decimal('declared_value', 15, 2)->nullable()->after('volume_cbm');
            $table->string('currency', 3)->default('IDR')->after('declared_value');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['declared_value', 'currency']);
        });
    }
};
