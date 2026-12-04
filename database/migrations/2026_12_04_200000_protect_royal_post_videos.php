<?php

use App\Enums\ContentType;
use App\Enums\MediaAssetType;
use App\Models\CommunityVideoView;
use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use App\Services\PublicCmsContentService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        MediaAsset::query()->where('type', MediaAssetType::Video->value)
            ->whereHas('editorialContents', fn ($query) => $query
                ->where('type', ContentType::Post->value)
                ->where('content_media_assets.role', 'attachment'))
            ->eachById(function (MediaAsset $video): void {
                $oldUrl = $video->publicUrl();
                app(RoyalVideoService::class)->protect($video);
                if (! $oldUrl || $oldUrl === $video->publicUrl()) {
                    return;
                }
                $oldUrl = str_starts_with($oldUrl, '/') ? url($oldUrl) : $oldUrl;
                foreach ($video->editorialContents()->where('type', ContentType::Post->value)->get() as $post) {
                    $key = 'cms-post-'.$post->id;
                    $oldKey = 'video-'.substr(hash('sha256', $key."\0".$oldUrl), 0, 32);
                    $newKey = 'video-'.substr(hash('sha256', $key."\0".$video->publicUrl()), 0, 32);
                    DB::transaction(function () use ($oldKey, $newKey): void {
                        CommunityVideoView::where('video_key', $oldKey)->eachById(function (CommunityVideoView $view) use ($newKey): void {
                            $replacement = CommunityVideoView::firstOrCreate([
                                'video_key' => $newKey, 'viewer_key' => $view->viewer_key,
                            ], $view->only(['post_key', 'user_id']));
                            if ($replacement->wasRecentlyCreated) {
                                $replacement->forceFill($view->only(['created_at', 'updated_at']))->save();
                            }
                            $view->delete();
                        });
                    });
                }
            });
        PublicCmsContentService::bumpCacheVersion();
    }

    public function down(): void
    {
        // Never expose paid originals when rolling back the database schema.
    }
};
