<?php

namespace Tests\Feature;

use App\Models\Expense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Translatable fields store a JSON {pl,en} map, so the stored value is roughly
 * twice the length of either translation. SQLite ignores VARCHAR limits, MySQL
 * (strict mode) rejects anything over 255 — so these columns must be TEXT.
 */
class TranslatableColumnsTest extends TestCase
{
    use RefreshDatabase;

    private const COLUMNS = [
        'budget_items'   => ['name', 'frequency'],
        'milestones'     => ['label'],
        'beneficiaries'  => ['hero_kicker', 'hero_title', 'cta_label', 'cta_bar_label'],
        'testimonials'   => ['author_role'],
        'expenses'       => ['description', 'vendor'],
        'progress_posts' => ['tag', 'title', 'image_alt'],
    ];

    public function test_translatable_columns_are_text(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertSame(
                    'text',
                    Schema::getColumnType($table, $column),
                    "{$table}.{$column} must be TEXT to hold a {pl,en} JSON map",
                );
            }
        }
    }

    public function test_max_length_translations_round_trip(): void
    {
        // 300 chars is the admin validation limit for an expense description.
        $pl = str_repeat('ż', 300);
        $en = str_repeat('e', 300);

        $expense = Expense::create([
            'expense_date' => '2026-01-01',
            'description'  => ['pl' => $pl, 'en' => $en],
            'amount_pln'   => 100,
        ]);

        app()->setLocale('pl');
        $this->assertSame($pl, $expense->fresh()->description);
        app()->setLocale('en');
        $this->assertSame($en, $expense->fresh()->description);
    }
}
