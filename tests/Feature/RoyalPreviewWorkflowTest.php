<?php

namespace Tests\Feature;

use App\Models\MediaAsset;
use App\Models\User;
use App\Services\EditorialWorkflowService;
use App\Services\Media\MediaLibraryService;
use App\Services\Media\RoyalVideoService;
use App\Services\PublicCms\CommunityPayloadBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RoyalPreviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        config()->set('public_cms.cache_store', 'array');
    }

    public function test_each_upload_appears_only_after_its_own_database_job_completes(): void
    {
        [$long, $short] = $this->publish();
        $this->assertDatabaseCount('jobs', 2);
        $this->get('/royals')->assertOk()->assertSee('Prueba Royal')
            ->assertSee('En preparación')->assertDontSee('data-royal-video-open')->assertDontSee('Adelanto ·');
        $this->head($long->publicUrl())->assertStatus(503);
        $this->head($short->publicUrl())->assertStatus(503);
        $this->getJson('/api/public-content/community')->assertOk()->assertJsonCount(0, 'posts.0.media_items');

        $this->runJob();
        $this->get('/royals')->assertOk()->assertSee($long->publicUrl(), false)
            ->assertSee('Adelanto · 0:15')->assertDontSee($short->publicUrl(), false);
        $this->runJob();
        $this->get('/royals')->assertOk()->assertSee($short->publicUrl(), false)
            ->assertDontSee('En preparación')->assertSee('Adelanto · 0:06')->assertSee('adelanto de 6 segundos');
        $this->assertDatabaseCount('jobs', 0);
        $this->assertClip($long, 15);
        $this->assertClip($short, 6);
    }

    public function test_replacement_only_queues_the_permanent_id_and_hides_the_old_version(): void
    {
        [$long, $short] = $this->publish();
        $this->runJob();
        $this->runJob();
        $oldPath = app(RoyalVideoService::class)->previewPath($long);
        $replacement = new UploadedFile(Storage::disk('local')->path($short->path), 'short.mp4', 'video/mp4', null, true);
        $updated = app(MediaLibraryService::class)->replaceUpload($long->uploadedBy, $long, $replacement, ['is_public' => true]);

        $this->assertDatabaseCount('jobs', 1);
        $this->assertSame($long->id, $updated->id);
        $this->assertFalse($updated->is_public);
        $this->assertSame('local', $updated->disk);
        Storage::disk('public')->assertMissing($updated->path);
        $this->get('/royals')->assertOk()->assertDontSee($updated->publicUrl(), false)->assertSee($short->publicUrl(), false);
        $this->head($updated->publicUrl())->assertStatus(503);
        $this->runJob();
        $this->assertNotSame($oldPath, app(RoyalVideoService::class)->previewPath($updated));
        $this->assertClip($updated, 6);
    }

    public function test_relinking_an_unchanged_royal_video_repairs_it_even_on_a_draft(): void
    {
        [$long] = $this->publish();
        $this->runJob();
        $this->runJob();
        $long->editorialContents()->detach();
        unlink(app(RoyalVideoService::class)->previewPath($long));
        app(EditorialWorkflowService::class)->createDraft($long->uploadedBy, [
            'title' => 'Borrador', 'type' => 'post',
            'media_assets' => [['id' => $long->id, 'role' => 'attachment']],
        ]);
        $this->assertDatabaseCount('jobs', 1);
        $this->runJob();
        $this->assertSame(15, app(RoyalVideoService::class)->previewSeconds($long));
        $this->head($long->publicUrl())->assertNotFound();
    }

    public function test_repair_covers_unlisted_and_corrupt_videos_and_skips_verified_files(): void
    {
        [$long, $short] = $this->publish();
        $this->runJob();
        $this->runJob();
        $service = app(RoyalVideoService::class);
        $longPath = $service->previewPath($long);
        $shortPath = $service->previewPath($short);
        unlink($longPath);
        file_put_contents($shortPath, 'QA');
        $this->get('/royals')->assertOk()->assertDontSee('data-royal-video-open');
        $this->head($short->publicUrl())->assertStatus(503);

        $long->editorialContents()->detach();
        $this->artisan('royal:prepare-previews')->expectsOutput('Prepared: 2; failed: 0.')->assertSuccessful();
        $this->assertSame(15, $service->previewSeconds($long));
        $this->assertClip($short, 6);
        config()->set('media.ffprobe_binary', '/nonexistent/ffprobe');
        $this->artisan('royal:prepare-previews')->expectsOutput('Prepared: 0; failed: 0.')->assertSuccessful();
    }

    public function test_missing_source_fails_the_audit_with_its_id_and_repairs_the_other_clip(): void
    {
        [$long, $short] = $this->publish();
        Storage::disk($long->disk)->delete($long->path);
        $this->artisan('royal:prepare-previews')
            ->expectsOutput("Royal video {$long->id} failed validation or preparation.")
            ->expectsOutput('Prepared: 1; failed: 1.')
            ->assertFailed();
        $this->assertClip($short, 6);
    }

    public function test_cached_post_rechecks_readiness_and_rejects_same_size_damage(): void
    {
        [$long] = $this->publish();
        $builder = app(CommunityPayloadBuilder::class);
        $cached = $builder->build(null);
        $this->assertEmpty($builder->forPlayback($cached, null)['posts'][0]['media_items']);
        $this->runJob();
        $this->assertCount(1, $builder->forPlayback($cached, null)['posts'][0]['media_items']);

        $path = app(RoyalVideoService::class)->previewPath($long);
        file_put_contents($path, str_repeat('x', filesize($path)));
        $this->assertEmpty($builder->forPlayback($cached, null)['posts'][0]['media_items']);
        $this->head($long->publicUrl())->assertStatus(503);
        $this->artisan('royal:prepare-previews')->assertSuccessful();
        $this->assertClip($long, 15);
    }

    public function test_first_audit_adopts_a_valid_legacy_clip_and_rejects_a_decodable_overlong_one(): void
    {
        [$long, $short] = $this->publish();
        $this->runJob();
        $this->runJob();
        $service = app(RoyalVideoService::class);
        $longPath = $service->previewPath($long);
        $shortPath = $service->previewPath($short);
        $inode = fileinode($longPath);
        unlink($longPath.'.json');
        unlink($shortPath.'.json');
        copy($longPath, $shortPath);
        $this->get('/royals')->assertOk()->assertDontSee('data-royal-video-open');
        $this->artisan('royal:prepare-previews')->assertSuccessful();
        $this->assertSame($inode, fileinode($longPath));
        $this->assertClip($long, 15);
        $this->assertClip($short, 6);
    }

    /** @return array{MediaAsset, MediaAsset} */
    private function publish(): array
    {
        $files = [];
        foreach ([21, 6] as $duration) {
            $name = "video-{$duration}.mp4";
            $path = Storage::disk('local')->path($name);
            (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'testsrc2=size=160x90:rate=10',
                '-t', (string) $duration, '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $path]))->mustRun();
            $files[] = new UploadedFile($path, $name, 'video/mp4', null, true);
        }
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->withSession(['admin_authenticated_at' => now()->timestamp])
            ->post(route('admin.site-editor.community-posts.store'), [
                'action' => 'publish', 'title' => 'Prueba Royal', 'body' => 'Adelantos',
                'published_on' => now()->toDateString(), 'attachments' => $files,
            ])->assertSessionHasNoErrors()->assertRedirect();
        $this->app['auth']->guard()->logout();
        $this->assertGuest();
        $assets = MediaAsset::where('type', 'video')->orderBy('id')->get();
        $this->assertCount(2, $assets);

        return $assets->all();
    }

    private function runJob(): void
    {
        $queue = config('queue.connections.database.queue');
        app('queue.worker')->runNextJob('database', $queue, new WorkerOptions(sleep: 0));
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    private function assertClip(MediaAsset $video, int $seconds): void
    {
        $clip = app(RoyalVideoService::class)->previewPath($video);
        $this->assertNotNull($clip);
        $this->assertNotSame(Storage::disk($video->disk)->path($video->path), $clip);
        $decoder = new Process(['ffmpeg', '-v', 'error', '-xerror', '-i', $clip, '-f', 'null', '-']);
        $this->assertSame(0, $decoder->run(), "Cannot decode preview for video {$video->id}");
        $probe = new Process(['ffprobe', '-v', 'error', '-select_streams', 'v:0',
            '-show_entries', 'stream=duration', '-of', 'csv=p=0', $clip]);
        $this->assertEqualsWithDelta($seconds, (float) $probe->mustRun()->getOutput(), 0.05);
        $this->head($video->publicUrl())->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $file = $this->withHeader('Range', 'bytes=0-99')->get($video->publicUrl())
            ->assertStatus(206)->baseResponse->getFile();
        $this->withoutHeader('Range');
        $this->assertSame($clip, $file->getPathname());
    }
}
