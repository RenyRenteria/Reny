<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_leads_with_the_collection_and_keeps_royal_pass_in_navigation(): void
    {
        $response = $this->get('/')->assertOk()->assertViewIs('newlanding')
            ->assertSee('Ver colección')
            ->assertDontSee('Ya soy Royal')
            ->assertDontSee('desde US$20')
            ->assertDontSee('id="coleccion-banner"', false)
            ->assertDontSee('data-home-video=', false);

        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$response->getContent());
        $xpath = new \DOMXPath($dom);
        $this->assertSame('Son of the Dragon', $xpath->evaluate('string(//main/section[1]//h1)'));
        $this->assertSame('#coleccion', $xpath->evaluate('string(//main/section[1]//a[normalize-space(.)="Ver colección"]/@href)'));
        $this->assertSame('coleccion', $xpath->evaluate('string(//main/section[2]/@id)'));
        $this->assertSame(1, $xpath->query('//h1')->length);
        $this->assertSame(8, $xpath->query('//article[@data-product-code]')->length);
        $this->assertSame(2, substr_count($response->getContent(), 'Royal Pass'));

        foreach (['Navegación principal', 'Navegación principal móvil'] as $label) {
            $links = $xpath->query('//nav[@aria-label="'.$label.'"]/a');
            $this->assertCount(5, $links);
            $this->assertSame([
                '#coleccion', route('shows'), route('music'), route('royals'), route('account.show'),
            ], array_map(fn ($link) => $link->getAttribute('href'), iterator_to_array($links)));
        }
    }

    public function test_home_features_the_complete_album_after_the_collection(): void
    {
        $this->get('/')->assertOk()->assertSeeInOrder([
            'id="coleccion"',
            'Ver toda la tienda',
            'id="album"',
            'Take a bite',
            'href="https://open.spotify.com/album/2PKVLO29avVXOQO6z8hVC3"',
            'href="https://music.apple.com/pa/album/take-a-bite/6790568132"',
            'href="https://www.youtube.com/playlist?list=OLAK5uy_nZ6mDrJnY2CkPRCVJFUm1Pw55YGXp9UVE"',
            '<footer class="site-footer">',
        ], false);
    }

    public function test_home_is_indexable_and_preview_canonical_points_to_home(): void
    {
        $home = $this->get('/?utm_source=instagram')->assertOk()
            ->assertHeaderMissing('X-Robots-Tag')
            ->assertDontSee('noindex')
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('property="og:image" content="'.asset('newlanding-assets/merch/son-of-the-dragon.webp').'"', false)
            ->assertSee('name="description"', false);
        $this->assertSame(1, substr_count($home->getContent(), '<title>'));

        $this->get('/newlanding')->assertOk()->assertViewIs('newlanding')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false);
    }

    public function test_home_keeps_the_same_campaign_and_member_destination_for_every_account_state(): void
    {
        foreach ([null, User::factory()->create(), User::factory()->royal()->create(), User::factory()->expiredRoyal()->create()] as $user) {
            if ($user) {
                $this->actingAs($user);
            }
            $this->get('/')->assertOk()
                ->assertSee('Ver colección')
                ->assertSee('href="'.route('royals').'"', false)
                ->assertSee('href="'.route('account.show').'"', false)
                ->assertDontSee('data-buy="royal"', false);
        }
    }

    public function test_admin_home_preview_matches_the_new_home_and_stays_private(): void
    {
        config(['admin.cms_enabled' => true, 'analytics.google.enabled' => true]);
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
        $this->actingAs($admin)->withSession(['admin_authenticated_at' => now()->timestamp]);

        $this->get(route('admin.site-editor.preview', ['page' => 'home']))
            ->assertOk()
            ->assertSee('Ver colección')
            ->assertSee('Take a bite')
            ->assertSee('Vista previa privada de la portada')
            ->assertSee('<title>Reny Renteria</title>', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->assertDontSee('googletagmanager.com/gtag/js')
            ->assertDontSee('data-home-video=', false);
    }

    public function test_preview_does_not_record_homepage_analytics(): void
    {
        config(['analytics.google.enabled' => true]);
        $this->get('/newlanding')->assertOk()
            ->assertSee('data-analytics-screen="newlanding"', false)
            ->assertDontSee('googletagmanager.com/gtag/js');
    }
}
