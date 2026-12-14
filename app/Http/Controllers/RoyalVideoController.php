<?php

namespace App\Http\Controllers;

use App\Enums\ContentType;
use App\Enums\MediaAssetType;
use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use App\Support\EntitlementMatrix;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class RoyalVideoController extends Controller
{
    public function __invoke(Request $request, MediaAsset $video, RoyalVideoService $videos): BinaryFileResponse
    {
        abort_unless($video->type === MediaAssetType::Video && data_get($video->metadata, 'royal_video'), 404);
        $posts = $video->editorialContents()->where('type', ContentType::Post->value)->wherePivot('role', 'attachment');
        if (! $request->user()?->isStaff()) {
            $posts->visibleFor($request->user());
        }
        abort_unless($posts->exists(), 404);
        abort_unless($video->disk && $video->path && Storage::disk($video->disk)->exists($video->path), 404);

        $full = EntitlementMatrix::canUseRoyalFeature($request->user());
        try {
            $path = $full
                ? Storage::disk($video->disk)->path($video->path)
                : $videos->previewPath($video);
            if ($path === null && $request->isMethod('GET')) {
                $videos->recoverMissingPreview($video);
            }
        } catch (Throwable $exception) {
            report($exception);
            $path = null;
        }
        abort_if($path === null, 503, 'El adelanto se está preparando. Intenta de nuevo en un momento.', ['Retry-After' => '5', 'Cache-Control' => 'no-store']);

        return response()->file($path, [
            'Content-Type' => $full ? ($video->mime_type ?: 'video/mp4') : 'video/mp4',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Vary' => 'Cookie',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
