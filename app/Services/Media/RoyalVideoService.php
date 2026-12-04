<?php

namespace App\Services\Media;

use App\Enums\MediaAssetType;
use App\Models\MediaAsset;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class RoyalVideoService
{
    public const PREVIEW_SECONDS = 15;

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

    public function previewPath(MediaAsset $video): string
    {
        $disk = Storage::disk(config('media.private_disk', 'local'));
        $key = hash('sha256', $video->id.'|'.$video->path.'|'.$video->checksum);
        $relative = 'royal-previews/'.$key.'.mp4';
        $path = $disk->path($relative);
        if ($disk->exists($relative)) {
            return $path;
        }

        return Cache::lock('royal-preview:'.$key, 150)->block(5, function () use ($video, $disk, $relative, $path): string {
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
                    '-vf', "scale='min(1280,iw)':-2", '-c:v', 'libx264',
                    '-preset', 'veryfast', '-crf', '25', '-pix_fmt', 'yuv420p',
                    '-c:a', 'aac', '-movflags', '+faststart', $temporary,
                ]);
                $process->setTimeout(120);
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
