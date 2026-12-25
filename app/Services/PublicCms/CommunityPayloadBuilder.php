<?php

namespace App\Services\PublicCms;

use App\Enums\ContentType;
use App\Enums\MediaAssetType;
use App\Models\EditorialContent;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Media\RoyalVideoService;
use App\Support\CommunityPostContent;
use App\Support\EntitlementMatrix;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;

class CommunityPayloadBuilder
{
    public function __construct(
        private readonly ContentQuery $contentQuery,
        private readonly PayloadMediaResolver $media,
        private readonly RoyalVideoService $videos,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(?User $user): array
    {
        $contents = $this->contentQuery->visibleContents($user, [ContentType::Post, ContentType::Poll])->get();
        $poll = $contents->first(function (EditorialContent $content): bool {
            if ($content->type !== ContentType::Poll) {
                return false;
            }

            $closesAt = $this->media->metadata($content, 'closes_at');

            return blank($closesAt) || CarbonImmutable::parse((string) $closesAt)->isFuture();
        });

        $posts = $contents
            ->where('type', ContentType::Post)
            ->values()
            ->map(fn (EditorialContent $content): array => $this->post($content))
            ->sortByDesc('sort_date')
            ->values()
            ->map(function (array $post): array {
                unset($post['sort_date']);

                return $post;
            })
            ->all();

        return [
            'posts' => $posts,
            'poll' => $poll instanceof EditorialContent ? $this->poll($poll) : null,
        ];
    }

    public function forPlayback(array $payload, ?User $user): array
    {
        if (EntitlementMatrix::canUseRoyalFeature($user) || empty($payload['posts'])) {
            return $payload;
        }

        $ids = collect($payload['posts'])->pluck('media_items')->collapse()->pluck('royal_video_id')->filter()->unique();
        $ready = $ids->isEmpty() ? collect() : rescue(fn () => MediaAsset::whereKey($ids->all())
            ->where('type', MediaAssetType::Video->value)
            ->where('metadata->royal_video', true)
            ->whereHas('editorialContents', fn ($query) => $query
                ->where('type', ContentType::Post->value)
                ->where('content_media_assets.role', 'attachment')
                ->visibleFor($user))
            ->get(), collect())
            ->mapWithKeys(fn (MediaAsset $video): array => [$video->publicUrl() => rescue(fn () => $this->videos->previewSeconds($video))]);

        foreach ($payload['posts'] as $index => $post) {
            $items = [];
            foreach ($post['media_items'] ?? [] as $item) {
                unset($item['preview_seconds']);
                // Older cache entries have the playback URL but no asset ID.
                if (isset($item['royal_video_id']) || str_starts_with($item['url'], url('/royals/videos/'))) {
                    $seconds = $ready->get($item['url']);
                    if (! $seconds) {
                        $payload['posts'][$index]['previews_pending'] = true;
                        $payload['posts'][$index]['image_url'] ??= $item['poster_url'] ?? null;

                        continue;
                    }
                    $item['preview_seconds'] = $seconds;
                }
                $items[] = $item;
            }
            $payload['posts'][$index]['media_items'] = $items;
        }

        return $payload;
    }

    /**
     * @return array<string, mixed>
     */
    private function post(EditorialContent $content): array
    {
        $publishedOn = trim((string) $this->media->metadata($content, 'published_on', ''));
        $displayDate = $publishedOn !== ''
            ? CarbonImmutable::parse($publishedOn, config('admin.publishing_timezone', 'America/Panama'))
            : ($content->published_at ?? $content->scheduled_at ?? $content->created_at);
        $cover = $this->coverUrl($content);
        $mediaItems = $this->postMediaItems($content);

        // A post cover identifies a single video. Keep distinct thumbnails for galleries.
        $videoIndexes = array_keys(array_column($mediaItems, 'type'), 'video', true);
        if ($cover && count($videoIndexes) === 1) {
            $mediaItems[$videoIndexes[0]]['poster_url'] = url($cover);
        }

        return [
            'key' => 'cms-post-'.$content->id,
            'title' => $content->title,
            'time' => $displayDate?->format('M j, Y') ?? 'Publicado',
            'sort_date' => $displayDate?->getTimestamp() ?? 0,
            'body_html' => CommunityPostContent::sanitize($content->body ?: $content->summary ?: ''),
            'image_url' => $cover ?? $this->externalImageUrl($content),
            'image_alt' => $content->title,
            'media_items' => $mediaItems,
            'comments_enabled' => (bool) $this->media->metadata($content, 'comments_enabled', true),
        ];
    }

    /**
     * @return array<int, array{type:string,url:string,label:string,embed_url?:string,poster_url?:string,royal_video_id?:int}>
     */
    public function postMediaItems(EditorialContent $content): array
    {
        return collect(CommunityPostContent::normalizeMediaUrls(
            Arr::wrap($this->media->metadata($content, 'media_items', []))
        ))
            ->concat($this->uploadedMediaItems($content))
            ->unique('url')
            ->values()
            ->all();
    }

    private function coverUrl(EditorialContent $content): ?string
    {
        $assetId = (int) $this->media->metadata($content, 'image_asset_id', 0);

        if ($assetId > 0) {
            return $this->media->mediaUrl($content, ['image_asset_id']);
        }

        return $content->mediaAssets
            ->first(fn (MediaAsset $asset): bool => $asset->pivot?->role === 'cover')
            ?->publicUrl();
    }

    private function externalImageUrl(EditorialContent $content): ?string
    {
        $url = trim((string) $this->media->metadata($content, 'image_url', ''));

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true)
            ? $url
            : null;
    }

    /**
     * @return array<int, array{type:string,url:string,poster_url?:string,label:string,royal_video_id?:int}>
     */
    private function uploadedMediaItems(EditorialContent $content): array
    {
        return $content->mediaAssets
            ->filter(fn (MediaAsset $asset): bool => $asset->pivot?->role === 'attachment')
            ->map(function (MediaAsset $asset) use ($content): ?array {
                $url = $asset->publicUrl();
                $type = match ($asset->type) {
                    MediaAssetType::Image, MediaAssetType::Thumbnail => 'image',
                    MediaAssetType::Video => 'video',
                    MediaAssetType::Audio => 'audio',
                    default => null,
                };

                if (! $url || ! $type) {
                    return null;
                }

                $url = str_starts_with($url, '/') ? url($url) : $url;
                $posterUrl = null;

                if ($type === 'video') {
                    $pivotMetadata = $this->pivotMetadata($asset->pivot?->metadata);
                    $thumbnail = $content->mediaAssets->firstWhere(
                        'id',
                        (int) ($pivotMetadata['thumbnail_asset_id'] ?? 0),
                    );
                    $posterUrl = $thumbnail?->type === MediaAssetType::Thumbnail
                        ? $thumbnail->publicUrl()
                        : null;
                    $posterUrl = $posterUrl && str_starts_with($posterUrl, '/')
                        ? url($posterUrl)
                        : $posterUrl;
                }

                return [
                    'type' => $type,
                    'url' => $url,
                    ...($type === 'video' && data_get($asset->metadata, 'royal_video') ? ['royal_video_id' => $asset->id] : []),
                    ...($posterUrl ? ['poster_url' => $posterUrl] : []),
                    'label' => $asset->original_filename,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function pivotMetadata(mixed $metadata): array
    {
        if (is_array($metadata)) {
            return $metadata;
        }

        if (! is_string($metadata) || $metadata === '') {
            return [];
        }

        $decoded = json_decode($metadata, true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<string, mixed>
     */
    private function poll(EditorialContent $content): array
    {
        $options = collect(Arr::wrap($this->media->metadata($content, 'options')))
            ->filter()
            ->values()
            ->map(fn (string $option, int $index): array => [
                'key' => 'option-'.($index + 1),
                'label' => $option,
                'votes' => 0,
            ])
            ->all();

        return [
            'content_id' => $content->id,
            'key' => 'cms-poll-'.$content->id,
            'question' => $this->media->metadata($content, 'question', $content->title),
            'options' => $options,
            'votes' => $this->media->metadata($content, 'votes', 'CMS poll'),
            'eligibility' => $this->media->metadata($content, 'eligibility', 'royal'),
            'closes_at' => $this->media->metadata($content, 'closes_at'),
        ];
    }
}
