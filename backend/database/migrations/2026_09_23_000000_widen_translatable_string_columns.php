<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Translatable fields hold a JSON {pl,en} map (see App\Casts\Translatable), so the
 * stored value outgrows VARCHAR(255) well before the admin validation limits do.
 * SQLite never enforced the limit; MySQL strict mode rejects the write.
 */
return new class extends Migration {
    /** table => [column => nullable] */
    private const COLUMNS = [
        'budget_items'   => ['name' => false, 'frequency' => true],
        'milestones'     => ['label' => false],
        'beneficiaries'  => ['hero_kicker' => true, 'hero_title' => true, 'cta_label' => true, 'cta_bar_label' => true],
        'testimonials'   => ['author_role' => true],
        'expenses'       => ['description' => false, 'vendor' => true],
        'progress_posts' => ['tag' => true, 'title' => false, 'image_alt' => true],
    ];

    public function up(): void {
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column => $nullable) {
                    $table->text($column)->nullable($nullable)->change();
                }
            });
        }
    }

    public function down(): void {
        foreach (self::COLUMNS as $table => $columns) {
            Schema::table($table, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column => $nullable) {
                    $table->string($column)->nullable($nullable)->change();
                }
            });
        }
    }
};
