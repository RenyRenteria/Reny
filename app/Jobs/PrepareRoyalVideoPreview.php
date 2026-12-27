<?php

namespace App\Jobs;

use App\Enums\MediaAssetType;
use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class PrepareRoyalVideoPreview implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    // Include probing and decoding, below the 86s lock and 90s database retry.
    public int $timeout = 84;

    public int $backoff = 60;

    public function __construct(public readonly int $videoId)
    {
        // Always durable and asynchronous, even if the app uses the sync driver.
        $this->onConnection('database');
        $this->afterCommit();
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Royal preview preparation exhausted its retries.', [
            'video_id' => $this->videoId,
            'exception' => $exception,
        ]);
    }

    public function handle(RoyalVideoService $videos): void
    {
        $video = MediaAsset::find($this->videoId);
        if (! $video || $video->type !== MediaAssetType::Video || ! data_get($video->metadata, 'royal_video')) {
            return;
        }

        $videos->preparePreview($video);
    }
}
