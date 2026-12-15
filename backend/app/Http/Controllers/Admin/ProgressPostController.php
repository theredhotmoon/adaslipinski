<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\ProgressPost;
use App\Support\YouTube;
use Closure;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\DB;

class ProgressPostController extends Controller
{
    public function index(): JsonResponse {
        return response()->json(ProgressPost::with(['image', 'photos'])->orderByDesc('published_at')->get());
    }

    public function store(Request $request): JsonResponse {
        $data = $request->validate([
            'tag'          => 'nullable|string|max:80',
            'title'        => 'required|string|max:250',
            'body'         => 'required|string',
            'image_id'     => 'nullable|exists:media,id',
            'image_alt'    => 'nullable|string|max:250',
            'amount_pln'   => 'nullable|integer|min:0',
            'published_at' => 'nullable|date',
            ...$this->mediaRules(),
        ]);

        $post = DB::transaction(function () use ($data) {
            $post = ProgressPost::create($data);
            $post->syncPhotos($data['media_ids'] ?? []);
            return $post;
        });

        return response()->json($post->load(['image', 'photos']), 201);
    }

    public function show(ProgressPost $progressPost): JsonResponse {
        return response()->json($progressPost->load(['image', 'photos']));
    }

    public function update(Request $request, ProgressPost $progressPost): JsonResponse {
        $data = $request->validate([
            'tag'          => 'sometimes|nullable|string|max:80',
            'title'        => 'sometimes|string|max:250',
            'body'         => 'sometimes|string',
            'image_id'     => 'sometimes|nullable|exists:media,id',
            'image_alt'    => 'sometimes|nullable|string|max:250',
            'amount_pln'   => 'sometimes|nullable|integer|min:0',
            'published_at' => 'sometimes|nullable|date',
            ...$this->mediaRules(),
        ]);

        DB::transaction(function () use ($progressPost, $data) {
            $progressPost->update($data);
            if (array_key_exists('media_ids', $data)) {
                $progressPost->syncPhotos($data['media_ids'] ?? []);
            }
        });

        return response()->json($progressPost->load(['image', 'photos']));
    }

    public function destroy(ProgressPost $progressPost): JsonResponse {
        $progressPost->delete();
        return response()->json(null, 204);
    }

    /** Diary multimedia: ordered photo ids and an optional YouTube link. */
    private function mediaRules(): array {
        return [
            'media_ids'   => 'sometimes|nullable|array|max:30',
            'media_ids.*' => 'integer|distinct|exists:media,id',
            'video_url'   => ['sometimes', 'nullable', 'string', 'max:300',
                function (string $attribute, mixed $value, Closure $fail) {
                    if ($value !== null && YouTube::idFrom($value) === null) {
                        $fail('Only YouTube links are supported.');
                    }
                },
            ],
        ];
    }
}
