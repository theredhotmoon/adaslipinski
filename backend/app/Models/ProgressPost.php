<?php
namespace App\Models;
use App\Casts\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgressPost extends Model {
    use HasFactory;

    protected $fillable = ['tag', 'title', 'body', 'image_id', 'image_alt', 'video_url', 'amount_pln', 'published_at'];
    protected $casts = [
        'amount_pln' => 'integer', 'published_at' => 'datetime',
        'tag' => Translatable::class, 'title' => Translatable::class,
        'body' => Translatable::class, 'image_alt' => Translatable::class,
    ];

    public function image() { return $this->belongsTo(Media::class, 'image_id'); }

    /** The post's photo gallery, in the order the admin arranged it. */
    public function photos() {
        return $this->belongsToMany(Media::class, 'progress_post_media')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    /** Replace the photo set with `$mediaIds`, keeping their order. */
    public function syncPhotos(array $mediaIds): void {
        $this->photos()->sync(
            collect(array_values(array_unique($mediaIds)))
                ->mapWithKeys(fn ($id, $i) => [$id => ['sort_order' => $i]])
                ->all()
        );
    }

    public function scopePublished($query) {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }
}
