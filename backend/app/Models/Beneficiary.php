<?php
namespace App\Models;
use App\Casts\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Beneficiary extends Model {
    use HasFactory;

    protected $fillable = [
        'name', 'full_name', 'age', 'birth_date', 'diagnosis', 'diagnosis_plain', 'story',
        'hero_kicker', 'hero_title', 'hero_subtitle',
        'cta_label', 'cta_bar_label', 'recurring_default', 'nfz_monthly_pln',
        'hero_image_id',
    ];

    public function heroImage() { return $this->belongsTo(Media::class, 'hero_image_id'); }

    /** Age in whole years: from `birth_date` when known, else the stored `age`. */
    public function currentAge(): ?int
    {
        return $this->birth_date ? (int) $this->birth_date->diffInYears(today()) : $this->age;
    }

    /** Whether today is the child's birthday (drives the yearly site rebuild). */
    public function hasBirthdayToday(): bool
    {
        if ($this->birth_date === null) {
            return false;
        }
        $birthday = $this->birth_date->format('m-d');
        // A 29 February birthday is celebrated on 28 February in non-leap years.
        if ($birthday === '02-29' && ! today()->isLeapYear()) {
            $birthday = '02-28';
        }

        return $birthday === today()->format('m-d');
    }

    protected $casts = [
        'recurring_default' => 'boolean', 'age' => 'integer', 'nfz_monthly_pln' => 'integer',
        'birth_date' => 'date:Y-m-d', 'story' => Translatable::class,
        'diagnosis' => Translatable::class, 'diagnosis_plain' => Translatable::class,
        'hero_kicker' => Translatable::class, 'hero_title' => Translatable::class,
        'hero_subtitle' => Translatable::class, 'cta_label' => Translatable::class,
        'cta_bar_label' => Translatable::class,
    ];
}
