<?php

namespace Tests\Feature;

use App\Enums\ContentType;
use App\Models\CommunityVideoView;
use App\Models\EditorialContent;
use App\Models\MediaAsset;
use App\Models\User;
use App\Services\Media\RoyalVideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Process as BackgroundProcess;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RoyalVideoPlaybackTest extends TestCase
{
    use RefreshDatabase;

    private MediaAsset $video;

    private EditorialContent $post;

    protected function setUp(): void
    {
        parent::setUp();
        BackgroundProcess::fake();
        Storage::fake('local');
        Storage::fake('public');
        config()->set('public_cms.cache_store', 'array');
        $path = Storage::disk('local')->path('royal-test.mp4');
        (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=blue:s=160x90:r=10', '-t', '24', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $path]))->mustRun();
        $this->video = MediaAsset::create([
            'type' => 'video', 'disk' => 'local', 'path' => 'royal-test.mp4',
            'original_filename' => 'royal-test.mp4', 'mime_type' => 'video/mp4',
            'extension' => 'mp4', 'size_bytes' => filesize($path), 'checksum' => hash_file('sha256', $path),
            'is_public' => false, 'processing_status' => 'ready', 'metadata' => ['royal_video' => true],
        ]);
        $this->post = EditorialContent::factory()->published()->create([
            'type' => ContentType::Post, 'title' => 'Royal backstage', 'body' => 'Our rehearsal',
        ]);
        $this->post->mediaAssets()->attach($this->video, ['role' => 'attachment']);
        app(RoyalVideoService::class)->preparePreview($this->video);
    }

    public function test_guest_receives_only_a_real_fifteen_second_clip_even_with_a_range_request(): void
    {
        $response = $this->get($this->video->publicUrl())->assertOk();
        $path = $response->baseResponse->getFile()->getPathname();
        $this->assertLessThanOrEqual(15.1, $this->duration($path));
        $this->assertGreaterThan(14.8, $this->duration($path));
        $this->assertNotSame(Storage::disk('local')->path($this->video->path), $path);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->withHeader('Range', 'bytes=0-99')->get($this->video->publicUrl())->assertStatus(206);
        $this->withoutHeader('Range')->get($this->video->publicUrl().'?full=1')->assertOk();
        $this->get('/royals')->assertOk()->assertSee('Adelanto · 0:15')->assertDontSee('/storage/royal-test.mp4', false)->assertDontSee('data-community-live-chat', false);
    }

    public function test_only_active_members_and_staff_receive_the_full_original(): void
    {
        foreach (['open', 'royal_expired', 'payment_failed', 'refunded'] as $status) {
            $user = User::factory()->create(['royal_status' => $status, 'royal_ends_at' => now()->addDay()]);
            $response = $this->actingAs($user)->get($this->video->publicUrl())->assertOk();
            $this->assertLessThanOrEqual(15.1, $this->duration($response->baseResponse->getFile()->getPathname()));
        }
        foreach ([User::factory()->royal()->create(), User::factory()->create(['role' => User::ROLE_ADMIN])] as $user) {
            $response = $this->actingAs($user)->get($this->video->publicUrl())->assertOk();
            $this->assertSame(Storage::disk('local')->path($this->video->path), $response->baseResponse->getFile()->getPathname());
            $this->assertGreaterThan(20, $this->duration($response->baseResponse->getFile()->getPathname()));
        }
        $this->get('/royals')->assertOk()->assertSee('Video completo')->assertDontSee('data-community-live-chat', false);
    }

    public function test_only_the_cms_shows_individual_counts_for_linked_and_uploaded_videos(): void
    {
        $this->post->update(['metadata' => ['media_items' => [
            'https://cdn.example.com/first.mp4',
            'https://cdn.example.com/photo.jpg',
            'https://cdn.example.com/unwatched.mp4',
        ]]]);
        $cms = route('admin.site-editor.show', ['page' => 'community']);
        $this->get($cms)->assertRedirect(route('admin.login'));
        $member = User::factory()->royal()->create();
        $this->actingAs($member)->get($cms)->assertForbidden();

        $videos = collect($this->get('/royals')->assertOk()->viewData('community')['posts'][0]['media_items'])
            ->where('type', 'video')->values();
        $this->assertCount(3, $videos);
        $this->postJson($videos[0]['view_endpoint'])->assertExactJson(['status' => 'ok', 'counted' => true]);
        $this->postJson($videos[2]['view_endpoint'])->assertExactJson(['status' => 'ok', 'counted' => true]);
        $this->actingAs(User::factory()->royal()->create())
            ->postJson($videos[2]['view_endpoint'])->assertExactJson(['status' => 'ok', 'counted' => true]);

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->withSession(['admin_authenticated_at' => now()->timestamp])
            ->get($cms)->assertOk()
            ->assertSeeTextInOrder(['Royal backstage', 'Video 1', '1 vista', 'Video 2', '0 vistas', 'Video 3', '2 vistas', 'royal-test.mp4'])
            ->assertDontSeeText('Video 4');
        $this->get('/royals')->assertOk()->assertDontSeeText('2 vistas')->assertDontSee('data-video-view-count', false);
        $this->getJson('/api/public-content/community')->assertOk()->assertDontSee('view_count', false);
    }

    public function test_expired_membership_is_checked_again_on_each_media_request(): void
    {
        $user = User::factory()->royal()->create();
        $this->actingAs($user)->get($this->video->publicUrl())->assertOk();
        $user->update(['royal_ends_at' => now()->subSecond()]);
        $response = $this->get($this->video->publicUrl())->assertOk();
        $this->assertLessThanOrEqual(15.1, $this->duration($response->baseResponse->getFile()->getPathname()));
    }

    public function test_draft_detached_and_unrelated_assets_are_not_publicly_playable(): void
    {
        $this->post->update(['status' => 'draft']);
        $this->get($this->video->publicUrl())->assertNotFound();
        $this->actingAs(User::factory()->royal()->create())->get($this->video->publicUrl())->assertNotFound();
        $this->post->update(['status' => 'published', 'scheduled_at' => now()->addDay()]);
        $this->get($this->video->publicUrl())->assertNotFound();
        $this->post->mediaAssets()->detach();
        $this->get($this->video->publicUrl())->assertNotFound();
    }

    public function test_protection_removes_the_legacy_public_original_and_is_repeatable(): void
    {
        Storage::disk('public')->put('old-video.mp4', 'original-private-video');
        $this->video->update(['disk' => 'public', 'path' => 'old-video.mp4', 'is_public' => true, 'metadata' => []]);
        $service = app(RoyalVideoService::class);
        $service->protect($this->video);
        $service->protect($this->video->fresh());
        Storage::disk('public')->assertMissing('old-video.mp4');
        Storage::disk('local')->assertExists('old-video.mp4');
        $this->assertFalse($this->video->fresh()->is_public);
        $this->assertStringContainsString('/royals/videos/', $this->video->fresh()->publicUrl());
    }

    public function test_preview_failure_never_falls_back_to_full_video(): void
    {
        unlink(app(RoyalVideoService::class)->previewPath($this->video));
        config()->set('media.video_thumbnails.ffmpeg_binary', '/nonexistent/ffmpeg');
        $this->get($this->video->publicUrl())->assertStatus(503)->assertHeader('Retry-After', '5');
        $this->assertFalse(app(RoyalVideoService::class)->hasPreview($this->video));
        $this->actingAs(User::factory()->royal()->create())->get($this->video->publicUrl())->assertOk();
    }

    public function test_only_playback_of_a_visible_missing_preview_starts_one_recovery_per_source(): void
    {
        $url = $this->video->publicUrl();
        $this->get($url)->assertOk();
        unlink(app(RoyalVideoService::class)->previewPath($this->video));
        $this->head($url)->assertStatus(503)->assertHeader('Retry-After', '5');
        $this->post->update(['status' => 'draft']);
        $this->get($url)->assertNotFound();
        BackgroundProcess::assertNothingRan();

        $this->post->update(['status' => 'published']);
        $this->get($url)->assertStatus(503);
        $this->withHeader('Range', 'bytes=0-99')->get($url)->assertStatus(503);
        BackgroundProcess::assertRanTimes(fn () => true, 1);

        $this->video->update(['checksum' => 'replacement']);
        $this->get($url)->assertStatus(503);
        BackgroundProcess::assertRanTimes(fn () => true, 2);
        $this->travel(91)->seconds();
        $this->get($url)->assertStatus(503);
        BackgroundProcess::assertRanTimes(fn () => true, 3);
    }

    public function test_deferred_recovery_runs_after_a_503_without_a_queue_worker(): void
    {
        // Execute the deferred callback in the test process to share the fake disk.
        config()->set('concurrency.default', 'sync');
        $url = $this->video->publicUrl();
        unlink(app(RoyalVideoService::class)->previewPath($this->video));
        $this->actingAs(User::factory()->royal()->create())->get($url)->assertOk();
        $this->assertFalse(app(RoyalVideoService::class)->hasPreview($this->video));
        $this->actingAs(User::factory()->create(['royal_status' => 'open']));
        $this->get($url)->assertStatus(503)->assertHeader('Retry-After', '5');
        $this->head($url)->assertOk()->assertHeader('Content-Type', 'video/mp4');
        $clip = $this->get($url)->assertOk()->baseResponse->getFile()->getPathname();
        $this->assertLessThanOrEqual(15.1, $this->duration($clip));
        $this->assertGreaterThan(14.8, $this->duration($clip));
        $this->withHeader('Range', 'bytes=0-99')->get($url)->assertStatus(206);
    }

    public function test_playback_uses_prepared_file_without_ffmpeg_and_never_encodes_a_missing_clip(): void
    {
        config()->set('media.video_thumbnails.ffmpeg_binary', '/nonexistent/ffmpeg');
        $this->get($this->video->publicUrl())->assertOk();
        config()->set('media.video_thumbnails.ffmpeg_binary', 'ffmpeg');
        unlink(app(RoyalVideoService::class)->previewPath($this->video));
        $this->get($this->video->publicUrl())->assertStatus(503);
        $this->assertFalse(app(RoyalVideoService::class)->hasPreview($this->video));
    }

    public function test_migration_preserves_views_and_recovers_an_interrupted_file_move(): void
    {
        $oldPath = 'previous-original.mp4';
        $original = file_get_contents(Storage::disk('local')->path($this->video->path));
        Storage::disk('local')->put($oldPath, $original);
        $this->video->update(['disk' => 'public', 'path' => $oldPath, 'is_public' => true, 'metadata' => []]);
        $postKey = 'cms-post-'.$this->post->id;
        $oldKey = 'video-'.substr(hash('sha256', $postKey."\0".url($this->video->publicUrl())), 0, 32);
        CommunityVideoView::create(['post_key' => $postKey, 'video_key' => $oldKey, 'viewer_key' => str_repeat('a', 64)]);
        $originalTimestamp = now()->subMonth()->startOfDay();
        CommunityVideoView::query()->update(['created_at' => $originalTimestamp]);
        $migration = require database_path('migrations/2026_12_04_200000_protect_royal_post_videos.php');
        $migration->up();
        $migration->up();
        $newKey = 'video-'.substr(hash('sha256', $postKey."\0".$this->video->fresh()->publicUrl()), 0, 32);
        $this->assertDatabaseCount('community_video_views', 1);
        $this->assertDatabaseHas('community_video_views', ['video_key' => $newKey]);
        $this->assertTrue(CommunityVideoView::sole()->created_at->equalTo($originalTimestamp));
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($oldPath);
    }

    public function test_shorter_videos_do_not_get_extended_to_fifteen_seconds(): void
    {
        $path = Storage::disk('local')->path('short.mp4');
        (new Process(['ffmpeg', '-v', 'error', '-y', '-f', 'lavfi', '-i', 'color=c=blue:s=160x90:r=10', '-t', '3', '-c:v', 'libx264', '-pix_fmt', 'yuv420p', $path]))->mustRun();
        $this->video->update(['path' => 'short.mp4', 'checksum' => hash_file('sha256', $path)]);
        app(RoyalVideoService::class)->preparePreview($this->video);
        $response = $this->get($this->video->publicUrl())->assertOk();
        $this->assertLessThanOrEqual(3.1, $this->duration($response->baseResponse->getFile()->getPathname()));
    }

    private function duration(string $path): float
    {
        $process = new Process(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'default=noprint_wrappers=1:nokey=1', $path]);
        $process->mustRun();

        return (float) trim($process->getOutput());
    }
}
