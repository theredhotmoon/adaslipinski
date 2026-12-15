<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Diary multimedia: any number of ordered photos per post (pivot to `media`) and an
     * optional YouTube link. The existing single `image_id` stays as the post's cover.
     */
    public function up(): void
    {
        Schema::create('progress_post_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('progress_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unique(['progress_post_id', 'media_id']);
        });

        Schema::table('progress_posts', function (Blueprint $table) {
            $table->string('video_url', 300)->nullable()->after('image_alt');
        });
    }

    public function down(): void
    {
        Schema::table('progress_posts', function (Blueprint $table) {
            $table->dropColumn('video_url');
        });
        Schema::dropIfExists('progress_post_media');
    }
};
