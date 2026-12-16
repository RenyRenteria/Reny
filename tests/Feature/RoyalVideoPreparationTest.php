<?php

namespace Tests\Feature;

use App\Jobs\PrepareRoyalVideoPreview;
use App\Models\MediaAsset;
use App\Services\Media\RoyalVideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RoyalVideoPreparationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function video(array $attributes = []): MediaAsset
    {
        return MediaAsset::create([...[
            'type' => 'video', 'disk' => 'local', 'path' => 'preview-source.mp4',
            'original_filename' => 'preview-source.mp4', 'mime_type' => 'video/mp4',
            'extension' => 'mp4', 'size_bytes' => 1, 'checksum' => 'original',
            'is_public' => false, 'processing_status' => 'ready', 'metadata' => ['royal_video' => true],
        ], ...$attributes]);
    }

    public function test_upload_waits_for_commit_and_uses_a_durable_queue_even_with_sync_default(): void
    {
        DB::beginTransaction();
        $video = $this->video();
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertFalse(app(RoyalVideoService::class)->hasPreview($video));

        DB::beginTransaction();
        $this->video();
        DB::rollBack();
        $this->assertDatabaseCount('jobs', 1);
    }

    public function test_replacement_and_newly_protected_video_are_queued_but_title_edits_are_not(): void
    {
        Queue::fake();
        $video = $this->video(['metadata' => []]);
        Queue::assertNothingPushed();
        $video->update(['metadata' => ['royal_video' => true]]);
        $video = $video->fresh();
        $video->update(['title' => 'New title']);
        Queue::assertPushed(PrepareRoyalVideoPreview::class, 1);
        $video->update(['path' => 'replacement.mp4', 'checksum' => 'new-source']);
        Queue::assertPushed(PrepareRoyalVideoPreview::class, 2);
        Queue::assertPushed(PrepareRoyalVideoPreview::class, fn ($job) => $job->videoId === $video->id
            && $job->connection === 'database' && $job->afterCommit && $job->timeout < 90);
    }

    public function test_prepared_clip_is_small_faststart_and_bounded_in_portrait_orientation(): void
    {
        $source = Storage::disk('local')->path('preview-source.mp4');
        (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'testsrc2=size=720x1280:rate=60',
            '-f', 'lavfi', '-i', 'sine=frequency=440:sample_rate=48000', '-t', '16', '-c:v', 'libx264',
            '-preset', 'ultrafast', '-crf', '18', '-c:a', 'aac', '-pix_fmt', 'yuv420p', $source]))->mustRun();
        $video = $this->video(['checksum' => hash_file('sha256', $source)]);
        $videos = app(RoyalVideoService::class);
        (new PrepareRoyalVideoPreview($video->id))->handle($videos);
        $path = $videos->previewPath($video);
        $probe = new Process(['ffprobe', '-v', 'error', '-show_streams', '-show_format', '-of', 'json', $path]);
        $probe->mustRun();
        $info = json_decode($probe->getOutput(), true);
        $this->assertLessThanOrEqual(15.1, (float) $info['format']['duration']);
        $this->assertGreaterThan(14.8, (float) $info['format']['duration']);
        $this->assertLessThanOrEqual(720, $info['streams'][0]['width']);
        $this->assertLessThanOrEqual(720, $info['streams'][0]['height']);
        $this->assertSame('30/1', $info['streams'][0]['r_frame_rate']);
        $this->assertSame('aac', $info['streams'][1]['codec_name']);
        $this->assertLessThan(filesize($source), filesize($path));
        $this->assertLessThan(2800000, filesize($path));
        $bytes = file_get_contents($path);
        $this->assertLessThan(strpos($bytes, 'mdat'), strpos($bytes, 'moov'));
        config()->set('media.video_thumbnails.ffmpeg_binary', '/nonexistent/ffmpeg');
        $this->assertSame($path, $videos->preparePreview($video));
        $this->assertSame(hash('sha256', $bytes), hash_file('sha256', $path));
    }

    public function test_browser_recordings_without_duration_metadata_get_a_bounded_preview(): void
    {
        $source = Storage::disk('local')->path('recorded.webm');
        (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=blue:s=160x90:r=25',
            '-t', '6', '-c:v', 'libvpx', '-live', '1', $source]))->mustRun();
        $video = $this->video(['path' => 'recorded.webm', 'mime_type' => 'video/webm', 'extension' => 'webm']);
        $videos = app(RoyalVideoService::class);
        $videos->preparePreview($video);
        $this->assertSame(6, $videos->previewSeconds($video));
    }

    public function test_backfill_continues_after_bad_file_and_skips_completed_previews(): void
    {
        $bad = $this->video(['path' => 'missing.mp4']);
        $source = Storage::disk('local')->path('preview-source.mp4');
        (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=blue:s=160x90:r=10',
            '-t', '2', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $source]))->mustRun();
        $good = $this->video();
        $this->artisan('royal:prepare-previews')->expectsOutput('Prepared: 1; failed: 1.')->assertExitCode(1);
        $this->assertTrue(app(RoyalVideoService::class)->hasPreview($good));
        $this->assertFalse(app(RoyalVideoService::class)->hasPreview($bad));
        $bad->delete();
        $this->artisan('royal:prepare-previews')->expectsOutput('Prepared: 0; failed: 0.')->assertSuccessful();
    }

    public function test_deleted_and_unprotected_assets_are_skipped_by_old_jobs(): void
    {
        $videos = $this->mock(RoyalVideoService::class);
        $videos->shouldNotReceive('preparePreview');
        $video = $this->video(['metadata' => []]);
        (new PrepareRoyalVideoPreview($video->id))->handle($videos);
        $video->delete();
        (new PrepareRoyalVideoPreview($video->id))->handle($videos);
    }
}
