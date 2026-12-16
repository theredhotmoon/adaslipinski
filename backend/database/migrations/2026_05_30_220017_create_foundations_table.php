<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('foundations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('krs')->nullable();
            $table->string('nip')->nullable();
            $table->string('regon')->nullable();
            $table->string('cel')->nullable();
            $table->string('address')->nullable();
            $table->string('web')->nullable();
            $table->string('blik_phone')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        // foundation_accounts/_links sort (and so run) before this file, so their
        // foreign keys are added here — MySQL rejects an FK to a not-yet-created table.
        foreach (self::CHILD_TABLES as $child) {
            Schema::table($child, function (Blueprint $table) {
                $table->foreign('foundation_id')->references('id')->on('foundations')->cascadeOnDelete();
            });
        }
    }
    public function down(): void {
        foreach (self::CHILD_TABLES as $child) {
            Schema::table($child, fn (Blueprint $table) => $table->dropForeign(['foundation_id']));
        }
        Schema::dropIfExists('foundations');
    }

    private const CHILD_TABLES = ['foundation_accounts', 'foundation_links'];
};
