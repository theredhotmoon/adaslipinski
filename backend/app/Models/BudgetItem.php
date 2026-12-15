<?php
namespace App\Models;
use App\Casts\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BudgetItem extends Model {
    use HasFactory;

    /** Allowed values of `cost_type`: how `cost_pln` is meant (per month / year / once). */
    public const COST_TYPES = ['monthly', 'yearly', 'one_off'];

    protected $fillable = ['slug', 'name', 'icon', 'frequency', 'cost_pln', 'cost_type', 'note', 'sort_order', 'active'];

    /** Mirror the DB default so freshly made models report it before a refresh. */
    protected $attributes = ['cost_type' => 'monthly'];
    protected $casts = [
        'cost_pln' => 'integer', 'sort_order' => 'integer', 'active' => 'boolean',
        'name' => Translatable::class, 'frequency' => Translatable::class, 'note' => Translatable::class,
    ];

    public function scopeActive($query) { return $query->where('active', true); }
    public function scopeOrdered($query) { return $query->orderBy('sort_order'); }
}
