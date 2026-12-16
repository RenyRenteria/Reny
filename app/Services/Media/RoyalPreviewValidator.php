<?php

namespace App\Services\Media;

use RuntimeException;
use Symfony\Component\Process\Process;

class RoyalPreviewValidator
{
    // The proof lives beside the versioned MP4 on shared private storage. Never
    // launch a decoder from the gallery, a HEAD check or a range request.
    public function verifiedSeconds(string $path): ?int
    {
        clearstatcache(true, $path);
        if (! is_file($path) || ! is_readable($path) || ! is_file($path.'.json') || ! is_readable($path.'.json')) {
            return null;
        }

        $proof = json_decode((string) file_get_contents($path.'.json'), true);
        if (! is_int($proof['seconds'] ?? null) || $proof['seconds'] < 1 || $proof['seconds'] > RoyalVideoService::PREVIEW_SECONDS
            || ($proof['bytes'] ?? null) !== filesize($path)
            || ($proof['hash'] ?? null) !== hash_file('xxh128', $path)) {
            return null;
        }

        return $proof['seconds'];
    }

    public function targetDuration(string $source): float
    {
        $info = $this->probe($source, includePackets: true);
        $duration = (float) ($info['streams'][0]['duration'] ?? 0);
        if ($duration <= 0) {
            // Browser recordings can omit duration entirely. Measure just the
            // video packets near the start, even if audio continues longer.
            $start = (float) ($info['streams'][0]['start_time'] ?? 0);
            foreach ($info['packets'] ?? [] as $packet) {
                $end = (float) ($packet['pts_time'] ?? 0) + (float) ($packet['duration_time'] ?? 0);
                $duration = max($duration, $end - $start);
            }
        }
        if (! isset($info['streams'][0]) || $duration <= 0) {
            throw new RuntimeException('Cannot determine Royal video duration.');
        }

        return min($duration, RoyalVideoService::PREVIEW_SECONDS);
    }

    public function validate(string $clip, float $target): string
    {
        $info = $this->probe($clip);
        $video = $info['streams'][0] ?? [];
        $duration = (float) ($video['duration'] ?? 0);
        // Allow one frame at 30 fps and rounding in the audio timebase.
        if (! in_array('mp4', explode(',', $info['format']['format_name'] ?? ''), true)
            || ($video['codec_name'] ?? '') !== 'h264' || $duration <= 0
            || abs($duration - $target) > 0.04
            || (float) ($info['format']['duration'] ?? INF) > min(RoyalVideoService::PREVIEW_SECONDS, $target + 0.04)) {
            throw new RuntimeException('Unexpected Royal preview format or duration.');
        }

        (new Process([
            config('media.video_thumbnails.ffmpeg_binary'), '-v', 'error', '-xerror',
            '-abort_on', 'empty_output', '-i', $clip, '-map', '0:v:0', '-map', '0:a:0?', '-f', 'null', '-',
        ]))->setTimeout(5)->mustRun();

        return json_encode([
            'seconds' => max(1, (int) round($duration)),
            'bytes' => filesize($clip),
            'hash' => hash_file('xxh128', $clip),
        ], JSON_THROW_ON_ERROR);
    }

    private function probe(string $path, bool $includePackets = false): array
    {
        $entries = 'stream=codec_name,start_time,duration:format=duration,format_name';
        $probe = new Process([
            config('media.ffprobe_binary'), '-v', 'error', '-select_streams', 'v:0',
            ...($includePackets ? ['-read_intervals', '%+'.(RoyalVideoService::PREVIEW_SECONDS + 1)] : []),
            '-show_entries', $entries.($includePackets ? ':packet=pts_time,duration_time' : ''),
            '-of', 'json', $path,
        ]);
        $probe->setTimeout(3)->mustRun();

        return json_decode($probe->getOutput(), true, flags: JSON_THROW_ON_ERROR);
    }
}
