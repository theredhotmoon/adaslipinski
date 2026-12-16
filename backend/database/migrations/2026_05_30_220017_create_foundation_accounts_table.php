<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('foundation_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('foundation_id'); // FK added in create_foundations_table (it runs after this file)
            $table->string('currency', 3);
            $table->string('iban');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('foundation_accounts'); }
};
