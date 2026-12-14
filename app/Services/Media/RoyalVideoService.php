<?php

namespace App\Services\Media;

use App\Enums\MediaAssetType;
use App\Jobs\PrepareRoyalVideoPreview;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Concurrency;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class RoyalVideoService
{
    public const PREVIEW_SECONDS = 15;

    private const PREVIEW_VERSION = '720p-v2';

    public function protect(MediaAsset $video): void
    {
        if ($video->type !== MediaAssetType::Video || ! $video->path) {
            return;
        }

        $privateDisk = config('media.private_disk', 'local');
        if ($privateDisk === config('media.public_disk', 'public')) {
            throw new RuntimeException('Royal videos require a private storage disk.');
        }
        if ($video->disk !== $privateDisk) {
            $source = Storage::disk($video->disk);
            $destination = Storage::disk($privateDisk);
            if ($source->exists($video->path)) {
                $stream = $source->readStream($video->path);
                if (! is_resource($stream)) {
                    throw new RuntimeException("Cannot read Royal video {$video->id}.");
                }
                try {
                    if (! $destination->put($video->path, $stream)
                        || $destination->size($video->path) !== $source->size($video->path)) {
                        throw new RuntimeException("Cannot protect Royal video {$video->id}.");
                    }
                } finally {
                    fclose($stream);
                }
            } elseif (! $video->checksum || ! $destination->exists($video->path)
                || hash_file('sha256', $destination->path($video->path)) !== $video->checksum) {
                // A prior interrupted deployment may have already moved this file.
                throw new RuntimeException("Cannot recover Royal video {$video->id}.");
            }
            // Remove the old public URL before switching the record. A failed
            // deletion aborts deployment rather than leaving a public original.
            if ($source->exists($video->path) && ! $source->delete($video->path)) {
                throw new RuntimeException("Cannot remove public Royal video {$video->id}.");
            }
        }

        $video->forceFill([
            'disk' => $privateDisk,
            'is_public' => false,
            'metadata' => [...($video->metadata ?? []), 'royal_video' => true],
        ])->save();
    }

    public function previewPath(MediaAsset $video): ?string
    {
        $disk = Storage::disk(config('media.private_disk', 'local'));
        $relative = $this->previewRelativePath($video);

        return $disk->exists($relative) ? $disk->path($relative) : null;
    }

    public function hasPreview(MediaAsset $video): bool
    {
        return $this->previewPath($video) !== null;
    }

    public function recoverMissingPreview(MediaAsset $video): void
    {
        // Coalesce range requests and simultaneous viewers for this exact source.
        $key = 'royal-preview-recovery:'.basename($this->previewRelativePath($video));
        if (! Cache::add($key, true, 90)) {
            return;
        }

        // A stalled queue cannot repair itself. Start the same job in a separate
        // process after the 503 response. Laravel skips failed responses by default.
        $videoId = $video->id;
        Concurrency::defer(static fn () => PrepareRoyalVideoPreview::dispatchSync($videoId))->always();
    }

    private function previewRelativePath(MediaAsset $video): string
    {
        $key = hash('sha256', self::PREVIEW_VERSION.'|'.$video->id.'|'.$video->disk.'|'.$video->path.'|'.$video->checksum);

        return 'royal-previews/'.$key.'.mp4';
    }

    public function preparePreview(MediaAsset $video): string
    {
        $disk = Storage::disk(config('media.private_disk', 'local'));
        $relative = $this->previewRelativePath($video);
        $path = $disk->path($relative);

        return Cache::lock('royal-preview:'.basename($relative), 80)->block(5, function () use ($video, $disk, $relative, $path): string {
            if ($disk->exists($relative)) {
                return $path;
            }
            $disk->makeDirectory('royal-previews');
            $temporary = $path.'.tmp.mp4';
            try {
                // Re-encode: stream-copy can retain frames beyond the cutoff.
                $process = new Process([
                    (string) config('media.video_thumbnails.ffmpeg_binary', 'ffmpeg'),
                    '-hide_banner', '-loglevel', 'error', '-y',
                    '-i', Storage::disk($video->disk)->path($video->path),
                    '-t', (string) self::PREVIEW_SECONDS,
                    '-map', '0:v:0', '-map', '0:a:0?',
                    '-vf', "scale=w='min(720,iw)':h='min(720,ih)':force_original_aspect_ratio=decrease:force_divisible_by=2,fps=30",
                    '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '28',
                    '-maxrate', '1200k', '-bufsize', '2400k', '-pix_fmt', 'yuv420p',
                    '-c:a', 'aac', '-b:a', '96k', '-ac', '2', '-map_metadata', '-1',
                    '-movflags', '+faststart', $temporary,
                ]);
                $process->setTimeout(60);
                $process->mustRun();
                if (! rename($temporary, $path)) {
                    throw new RuntimeException('Cannot save Royal video preview.');
                }

                return $path;
            } finally {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        });
    }
}
