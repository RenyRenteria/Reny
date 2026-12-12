<?php

namespace Tests\Feature;

use App\Models\CommunityVideoView;
use App\Models\User;
use App\Services\CommunityInteractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityVideoViewsTest extends TestCase
{
    use RefreshDatabase;

    private const VIDEO_URL = 'https://cdn.example.com/royals/backstage.mp4';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('public_cms.cache_store', 'array');
        config()->set('reny_catalog.community.posts', [[
            'key' => 'backstage-post',
            'title' => 'Backstage con Reny',
            'body' => 'Mira el ensayo.',
            'media_items' => [self::VIDEO_URL],
        ]]);
    }

    public function test_guest_video_view_is_counted_once_per_session_without_exposing_totals(): void
    {
        $video = $this->videoPayload();
        $this->assertArrayNotHasKey('view_count', $video);

        $this->postJson($video['view_endpoint'])
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'counted' => true]);

        $this->postJson($video['view_endpoint'])
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'counted' => false]);

        $this->assertDatabaseCount('community_video_views', 1);
        $this->get('/royals')->assertOk()->assertDontSee('data-video-view-count', false);
        $this->actingAs(User::factory()->royal()->create())->get('/royals')
            ->assertOk()
            ->assertSee('data-community-video-view', false)
            ->assertSee('data-view-endpoint="'.$video['view_endpoint'].'"', false)
            ->assertDontSee('data-video-view-count', false)
            ->assertDontSeeText('1 vista');
    }

    public function test_authenticated_video_view_is_counted_once_per_user_across_sessions(): void
    {
        $user = User::factory()->create();
        $video = $this->videoPayload($user);

        app(CommunityInteractionService::class)->recordVideoView(
            $user,
            'first-session',
            'backstage-post',
            $video['view_key'],
            [],
        );
        $result = app(CommunityInteractionService::class)->recordVideoView(
            $user,
            'second-session',
            'backstage-post',
            $video['view_key'],
            [],
        );

        $this->assertFalse($result['counted']);
        $this->assertDatabaseCount('community_video_views', 1);
        $this->assertSame($user->id, CommunityVideoView::query()->sole()->user_id);
    }

    public function test_different_guest_sessions_increment_the_same_video_counter(): void
    {
        $community = app(CommunityInteractionService::class);
        $video = $this->videoPayload();

        $community->recordVideoView(null, 'guest-session-one', 'backstage-post', $video['view_key'], []);
        $result = $community->recordVideoView(null, 'guest-session-two', 'backstage-post', $video['view_key'], []);

        $this->assertTrue($result['counted']);
        $this->assertSame(2, CommunityVideoView::where('video_key', $video['view_key'])->count());
    }

    public function test_unknown_video_cannot_create_a_view(): void
    {
        $this->postJson(route('community.posts.videos.views.store', [
            'post' => 'backstage-post',
            'video' => 'video-does-not-exist',
        ]))->assertNotFound();

        $this->assertDatabaseCount('community_video_views', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function videoPayload(?User $user = null): array
    {
        $viewModel = app(CommunityInteractionService::class)->viewModel($user, []);

        return $viewModel['posts'][0]['media_items'][0];
    }
}
