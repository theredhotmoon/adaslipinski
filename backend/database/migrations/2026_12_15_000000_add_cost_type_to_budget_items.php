<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How a budget item's `cost_pln` should be read: per month, per year, or a single
     * one-off purchase (equipment, orthoses). Existing rows were all monthly figures.
     */
    public function up(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->string('cost_type', 16)->default('monthly')->after('cost_pln');
        });
    }

    public function down(): void
    {
        Schema::table('budget_items', function (Blueprint $table) {
            $table->dropColumn('cost_type');
        });
    }
};
