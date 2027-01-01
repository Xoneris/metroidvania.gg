<?php

namespace Tests\Feature;

use App\Models\ManagedAds;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ManagedAdViewTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/140.0 Safari/537.36';

    private function addAd(): ManagedAds
    {
        return ManagedAds::create([
            'name' => 'Ad',
            'media' => 'ad.png',
            'size' => '728x90px',
            'status' => 'active',
            'priority' => 'normal',
            'link' => 'https://example.com',
            'clickedAmount' => 0,
        ]);
    }

    private function recordView(int $adId, string $pageType = 'home', string $userAgent = self::BROWSER)
    {
        return $this->withHeader('User-Agent', $userAgent)
            ->postJson("/managed-content/{$adId}/seen", ['page_type' => $pageType]);
    }

    public function test_views_are_added_up_per_ad_day_and_page_type(): void
    {
        $ad = $this->addAd();
        $otherAd = $this->addAd();

        $this->travelTo('2027-01-31 12:00:00');
        $this->recordView($ad->id)->assertNoContent();
        $this->recordView($ad->id)->assertNoContent();
        $this->recordView($ad->id, 'list')->assertNoContent();
        $this->recordView($otherAd->id)->assertNoContent();

        $this->travelTo('2027-02-01 12:00:00');
        $this->recordView($ad->id)->assertNoContent();

        $this->assertDatabaseCount('managed_ad_daily_stats', 4);

        foreach ([
            [$ad->id, '2027-01-31', 'home', 2],
            [$ad->id, '2027-01-31', 'list', 1],
            [$otherAd->id, '2027-01-31', 'home', 1],
            [$ad->id, '2027-02-01', 'home', 1],
        ] as [$id, $date, $pageType, $views]) {
            $this->assertDatabaseHas('managed_ad_daily_stats', [
                'managed_ad_id' => $id,
                'date' => $date,
                'page_type' => $pageType,
                'views' => $views,
                'clicks' => 0,
            ]);
        }
    }

    public function test_bots_and_logged_in_visits_are_not_counted(): void
    {
        $ad = $this->addAd();

        $this->recordView($ad->id, 'home', 'Mozilla/5.0 (compatible; Googlebot/2.1)')->assertNoContent();
        $this->actingAs(User::factory()->create());
        $this->recordView($ad->id)->assertNoContent();

        $this->assertDatabaseCount('managed_ad_daily_stats', 0);
    }

    public function test_a_cubot_phone_is_counted(): void
    {
        $this->recordView($this->addAd()->id, 'home', 'Mozilla/5.0 (Linux; Android 11; CUBOT X30) Chrome/140.0')->assertNoContent();

        $this->assertDatabaseCount('managed_ad_daily_stats', 1);
    }

    public function test_unknown_ads_and_page_types_are_rejected(): void
    {
        $ad = $this->addAd();

        $this->recordView($ad->id + 1)->assertNotFound();
        $this->recordView($ad->id, 'something')->assertUnprocessable();

        $this->assertDatabaseCount('managed_ad_daily_stats', 0);
    }

    public function test_the_ad_manager_shows_total_views_and_clicks(): void
    {
        $ad = $this->addAd();
        $ad->update(['clickedAmount' => 7]);
        $this->addAd();

        $this->travelTo('2027-01-31 12:00:00');
        $this->recordView($ad->id);
        $this->recordView($ad->id, 'list');
        $this->travelTo('2027-02-01 12:00:00');
        $this->recordView($ad->id);

        $this->actingAs(User::factory()->create())
            ->get('/Dashboard/ad-manager')
            ->assertInertia(fn (Assert $page) => $page
                ->where('ads.0.views', 3)
                ->where('ads.0.clickedAmount', 7)
                ->where('ads.1.views', 0)
                ->where('ads.1.clickedAmount', 0)
            );
    }

    public function test_clicks_are_added_to_the_total_and_the_day(): void
    {
        $ad = $this->addAd();
        $this->withHeader('User-Agent', self::BROWSER);

        $this->travelTo('2027-01-31 12:00:00');
        $this->recordView($ad->id);
        $this->get("/managed-content/{$ad->id}?page_type=home")->assertRedirect('https://example.com');
        $this->get("/managed-content/{$ad->id}?page_type=home")->assertRedirect('https://example.com');

        $this->travelTo('2027-02-01 12:00:00');
        $this->get("/managed-content/{$ad->id}?page_type=something")->assertRedirect('https://example.com');
        $this->get("/managed-content/{$ad->id}")->assertRedirect('https://example.com');

        $this->assertSame(4, $ad->refresh()->clickedAmount);
        $this->assertDatabaseCount('managed_ad_daily_stats', 2);
        $this->assertDatabaseHas('managed_ad_daily_stats', ['date' => '2027-01-31', 'page_type' => 'home', 'views' => 1, 'clicks' => 2]);
        $this->assertDatabaseHas('managed_ad_daily_stats', ['date' => '2027-02-01', 'page_type' => 'other', 'views' => 0, 'clicks' => 2]);
    }

    public function test_clicks_by_bots_and_logged_in_users_only_redirect(): void
    {
        $ad = $this->addAd();

        $this->withHeader('User-Agent', 'Googlebot/2.1')
            ->get("/managed-content/{$ad->id}?page_type=home")->assertRedirect('https://example.com');
        $this->actingAs(User::factory()->create())->withHeader('User-Agent', self::BROWSER)
            ->get("/managed-content/{$ad->id}?page_type=home")->assertRedirect('https://example.com');

        $this->assertSame(0, $ad->refresh()->clickedAmount);
        $this->assertDatabaseCount('managed_ad_daily_stats', 0);
    }
}
