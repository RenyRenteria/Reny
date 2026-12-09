<?php

namespace App\Jobs;

use App\Enums\MediaAssetType;
use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class PrepareRoyalVideoPreview implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 75;

    public int $backoff = 60;

    public function __construct(public readonly int $videoId)
    {
        // Always durable and asynchronous, even if the app uses the sync driver.
        $this->onConnection('database');
        $this->afterCommit();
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
