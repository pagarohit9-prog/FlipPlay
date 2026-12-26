<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    // Endpoint baca ini dipakai sebagai katalog publik FlipPlay.
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
        ]);

        $items = Media::query()
            ->when(isset($filters['search']) && $filters['search'] !== '', function ($query) use ($filters): void {
                $query->where('title', 'like', '%' . $filters['search'] . '%');
            })
            ->withCount('users')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        return MediaResource::collection($items);
    }

    public function show(Media $media): MediaResource
    {
        return new MediaResource($media->load('users'));
    }

    // Seluruh method tulis di controller ini hanya dipanggil dari route Creator Studio.
    public function store(SaveMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $thumbnail = $request->file('thumbnail');
        unset($data['thumbnail']);

        if ($thumbnail) {
            $data['thumbnail_path'] = $thumbnail->store('media/thumbnails', 'public');
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional(['message' => 'Konten berhasil ditambahkan.'])
            ->response()
            ->setStatusCode(201);
    }

    public function update(SaveMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->validated();
        $thumbnail = $request->file('thumbnail');
        unset($data['thumbnail']);

        $oldThumbnailPath = $media->thumbnail_path;

        if ($thumbnail) {
            $data['thumbnail_path'] = $thumbnail->store('media/thumbnails', 'public');
        }

        $media->update($data);

        if ($thumbnail && $oldThumbnailPath) {
            Storage::disk('public')->delete($oldThumbnailPath);
        }

        return new MediaResource($media->refresh());
    }

    public function destroy(Media $media): JsonResponse
    {
        $thumbnailPath = $media->thumbnail_path;
        $media->delete(); // Relasi pivot ikut terhapus melalui ON DELETE CASCADE.

        if ($thumbnailPath) {
            Storage::disk('public')->delete($thumbnailPath);
        }

        return response()->json([
            'message' => 'Konten berhasil dihapus.',
            'data' => null,
        ], 200);
    }
}
