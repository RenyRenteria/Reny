<?php

namespace Tests\Feature;

use App\Models\SitePageSetting;
use App\Models\User;
use App\Services\StorefrontSettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class LegacyHomeTemplateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-08-13 11:34:00', 'America/Panama'));
        config()->set('public_cms.cache_store', 'array');
        Cache::store('array')->flush();
    }

    public function test_mobile_show_card_restores_its_contrast_after_hover(): void
    {
        $css = $this->frontendCssSource();

        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 53\.75rem\).*\.home-shell \.home-show-card:hover\s*\{\s*border-color:\s*rgba\(255, 228, 153, 0\.36\);\s*background:\s*radial-gradient\(circle at 100% 0, rgba\(231, 170, 81, 0\.15\), transparent 38%\),\s*linear-gradient\(135deg, rgba\(23, 17, 11, 0\.98\), rgba\(43, 31, 20, 0\.96\)\);/s',
            $css,
        );
    }

    public function test_home_selects_the_nearest_future_event_by_instant_across_timezones(): void
    {
        $this->view('home', [
            'publicCms' => [
                'storefront' => [
                    'slots' => [
                        'event_primary' => [
                            'title' => 'Later Panama Show',
                            'countdown_at' => '2026-09-21 19:30:00',
                            'timezone' => 'America/Panama',
                        ],
                        'event_secondary' => [
                            'title' => 'Sooner New York Show',
                            'countdown_at' => '2026-09-21 19:30:00',
                            'timezone' => 'America/New_York',
                        ],
                    ],
                ],
            ],
            'rsvpTickets' => [],
        ])
            ->assertSee('Sooner New York Show')
            ->assertSee('data-countdown-at="2026-09-21T19:30:00-04:00"', false)
            ->assertDontSee('Later Panama Show')
            ->assertDontSee('data-countdown-at="2026-09-21T19:30:00-05:00"', false);
    }

    public function test_home_uses_future_starts_at_when_countdown_at_is_blank(): void
    {
        $response = $this->view('home', [
            'publicCms' => [
                'storefront' => [
                    'slots' => [
                        'event_primary' => [
                            'title' => 'Future Starts At Show',
                            'countdown_at' => '',
                            'starts_at' => '2026-08-14 19:30:00',
                            'timezone' => 'America/Panama',
                        ],
                    ],
                ],
            ],
            'rsvpTickets' => [],
        ]);

        $response
            ->assertSee('Future Starts At Show')
            ->assertSee('data-countdown-at="2026-08-14T19:30:00-05:00"', false);

        $this->assertSame(1, substr_count((string) $response, 'class="home-show-card"'));
    }

    public function test_home_ignores_expired_and_invalid_events_when_selecting_the_next_show(): void
    {
        $response = $this->view('home', [
            'publicCms' => [
                'storefront' => [],
                'events' => [
                    [
                        'title' => 'Expired Show',
                        'starts_at' => '2026-08-13 10:00:00',
                        'timezone' => 'America/Panama',
                    ],
                    [
                        'title' => 'Invalid Date Show',
                        'starts_at' => 'not-a-date',
                        'timezone' => 'America/Panama',
                    ],
                    [
                        'title' => 'Next Valid Show',
                        'starts_at' => '2026-08-14 20:00:00',
                        'timezone' => 'America/Panama',
                    ],
                ],
            ],
            'rsvpTickets' => [],
        ]);

        $response
            ->assertSee('Next Valid Show')
            ->assertDontSee('Expired Show')
            ->assertDontSee('Invalid Date Show');

        $this->assertSame(1, substr_count((string) $response, 'class="home-show-card"'));
    }

    public function test_home_renders_no_card_when_all_events_are_expired_or_start_exactly_now(): void
    {
        $response = $this->view('home', [
            'publicCms' => [
                'storefront' => [],
                'events' => [
                    [
                        'title' => 'Expired Show',
                        'starts_at' => '2026-08-13 10:00:00',
                        'timezone' => 'America/Panama',
                    ],
                    [
                        'title' => 'Starting Now Show',
                        'starts_at' => '2026-08-13 11:34:00',
                        'timezone' => 'America/Panama',
                    ],
                ],
            ],
            'rsvpTickets' => [],
        ]);

        $response
            ->assertDontSee('Expired Show')
            ->assertDontSee('Starting Now Show');

        $this->assertSame(0, substr_count((string) $response, 'class="home-show-card"'));
    }

    public function test_home_falls_back_to_storefront_events_when_payload_events_are_empty(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->view('home', [
            'publicCms' => [
                'events' => [],
            ],
            'rsvpTickets' => [],
        ]);

        $response
            ->assertSee('Upcoming Shows')
            ->assertSee('Reny Renteria en Concierto')
            ->assertDontSee('Festival de la Rosa Dorada')
            ->assertSee('class="home-royal-pass is-selected"', false);
    }

    public function test_home_prefers_current_storefront_events_over_legacy_cached_events(): void
    {
        SitePageSetting::create([
            'page' => StorefrontSettingsService::PAGE,
            'section' => StorefrontSettingsService::SECTION,
            'status' => SitePageSetting::STATUS_PUBLISHED,
            'payload' => [
                'slots' => [
                    'event_primary' => [
                        'title' => 'Current Published Event',
                        'description' => "Current venue\nNov 15 - 8:00 PM",
                        'cta_label' => 'CURRENT CTA',
                        'product_key' => 'current-published-event',
                        'countdown_at' => '2026-11-15 20:00:00',
                        'timezone' => 'America/Panama',
                    ],
                ],
            ],
            'published_at' => now(),
        ]);

        $this->view('home', [
            'publicCms' => [
                'events' => [
                    [
                        'title' => 'Stale Cached Event',
                        'description' => "Old venue\nOct 1 - 7:00 PM",
                        'cta_label' => 'OLD CTA',
                        'product_key' => 'stale-cached-event',
                    ],
                ],
            ],
            'rsvpTickets' => [],
        ])
            ->assertSee('Current Published Event')
            ->assertSee('CURRENT CTA')
            ->assertSee('data-free-event-rsvp="current-published-event"', false)
            ->assertDontSee('Stale Cached Event')
            ->assertDontSee('OLD CTA');
    }
}
