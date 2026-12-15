<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `story`: the child's story, editable by the family (translatable JSON {pl,en};
     * paragraphs separated by blank lines). `birth_date`: lets the site compute the
     * child's age instead of someone updating `age` by hand every year.
     */
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->text('story')->nullable()->after('diagnosis_plain');
            $table->date('birth_date')->nullable()->after('age');
        });
    }

    public function down(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropColumn(['story', 'birth_date']);
        });
    }
};
