<?php

namespace App\Console\Commands;

use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class PrepareRoyalPreviews extends Command
{
    protected $signature = 'royal:prepare-previews';

    protected $description = 'Verify all Royal videos and repair missing or invalid previews';

    public function handle(RoyalVideoService $videos): int
    {
        $failed = 0;
        $prepared = 0;
        foreach (MediaAsset::where('type', 'video')->where('metadata->royal_video', true)->lazyById() as $video) {
            try {
                if (! $videos->hasPreview($video)) {
                    $videos->preparePreview($video);
                    $prepared++;
                }
            } catch (Throwable $exception) {
                $this->error('Royal video '.$video->id.' failed validation or preparation.');
                Log::error('Could not prepare Royal preview.', ['video_id' => $video->id, 'exception' => $exception]);
                $failed++;
            }
        }
        $this->info("Prepared: {$prepared}; failed: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
