<?php

namespace App\Console\Commands;

use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use Illuminate\Console\Command;
use Throwable;

class PrepareRoyalPreviews extends Command
{
    protected $signature = 'royal:prepare-previews';

    protected $description = 'Prepare missing Royal previews before visitors play them';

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
                report($exception);
                $this->error('Could not prepare video '.$video->id.'. Check the application log.');
                $failed++;
            }
        }
        $this->info("Prepared: {$prepared}; failed: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
