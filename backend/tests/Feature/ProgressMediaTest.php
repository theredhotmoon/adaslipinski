<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\ProgressPost;
use App\Models\User;
use App\Support\YouTube;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProgressMediaTest extends TestCase
{
    use RefreshDatabase;

    private function media(string $path): Media
    {
        return Media::create(['file_path' => $path, 'disk' => 'public']);
    }

    private function publishedPost(): ProgressPost
    {
        return ProgressPost::factory()->create(['published_at' => now()->subDay()]);
    }

    public function test_admin_can_attach_ordered_photos_and_a_youtube_link(): void
    {
        Passport::actingAs(User::factory()->create());
        $post = $this->publishedPost();
        [$a, $b] = [$this->media('cms/a.jpg'), $this->media('cms/b.jpg')];

        $this->putJson("/api/admin/progress/{$post->id}", [
            'media_ids' => [$b->id, $a->id],
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ])->assertOk();

        $this->getJson('/api/cms/site')
            ->assertOk()
            ->assertJsonPath('progress.0.photos.0.id', $b->id)
            ->assertJsonPath('progress.0.photos.1.id', $a->id)
            ->assertJsonPath('progress.0.videoId', 'dQw4w9WgXcQ');
    }

    public function test_media_ids_replace_the_previous_set_and_can_be_cleared(): void
    {
        Passport::actingAs(User::factory()->create());
        $post = $this->publishedPost();
        [$a, $b] = [$this->media('cms/a.jpg'), $this->media('cms/b.jpg')];

        $this->putJson("/api/admin/progress/{$post->id}", ['media_ids' => [$a->id, $b->id]])->assertOk();
        $this->putJson("/api/admin/progress/{$post->id}", ['media_ids' => [$b->id]])->assertOk();
        $this->assertSame([$b->id], $post->fresh()->photos->pluck('id')->all());

        $this->putJson("/api/admin/progress/{$post->id}", ['media_ids' => [], 'video_url' => null])->assertOk();
        $this->getJson('/api/cms/site')
            ->assertJsonPath('progress.0.photos', [])
            ->assertJsonPath('progress.0.videoId', null);
    }

    public function test_non_youtube_links_and_unknown_media_are_rejected(): void
    {
        Passport::actingAs(User::factory()->create());
        $post = $this->publishedPost();

        $this->putJson("/api/admin/progress/{$post->id}", ['video_url' => 'https://vimeo.com/123'])
            ->assertStatus(422)->assertJsonValidationErrors('video_url');
        $this->putJson("/api/admin/progress/{$post->id}", ['media_ids' => [999]])
            ->assertStatus(422)->assertJsonValidationErrors('media_ids.0');
    }

    public function test_photos_can_be_set_when_creating_a_post(): void
    {
        Passport::actingAs(User::factory()->create());
        $a = $this->media('cms/a.jpg');

        $res = $this->postJson('/api/admin/progress', [
            'title' => 'Nowy wpis', 'body' => 'Treść', 'published_at' => now()->subHour()->toDateTimeString(),
            'media_ids' => [$a->id], 'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertCreated();

        $post = ProgressPost::findOrFail($res->json('id'));
        $this->assertSame([$a->id], $post->photos->pluck('id')->all());
    }

    #[DataProvider('youtubeUrls')]
    public function test_youtube_id_is_parsed_from_common_url_shapes(string $url, ?string $id): void
    {
        $this->assertSame($id, YouTube::idFrom($url));
    }

    public static function youtubeUrls(): array
    {
        return [
            'watch'      => ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s', 'dQw4w9WgXcQ'],
            'short link' => ['https://youtu.be/dQw4w9WgXcQ?si=abc', 'dQw4w9WgXcQ'],
            'shorts'     => ['https://youtube.com/shorts/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'embed'      => ['https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'mobile'     => ['https://m.youtube.com/watch?v=dQw4w9WgXcQ', 'dQw4w9WgXcQ'],
            'other host' => ['https://vimeo.com/123456', null],
            'lookalike'  => ['https://youtube.com.evil.test/watch?v=dQw4w9WgXcQ', null],
            'no id'      => ['https://www.youtube.com/', null],
        ];
    }
}
