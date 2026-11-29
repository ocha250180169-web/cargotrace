<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RssNewsFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_dashboard_can_load_and_cache_rss_articles(): void
    {
        Cache::forget('cargotrace.news.supply_chain_dive');
        Cache::forget('cargotrace.news.supply_chain_dive.last_success');
        Http::fake([
            'https://www.supplychaindive.com/feeds/news/' => Http::response(
                '<?xml version="1.0"?><rss version="2.0"><channel><title>Supply Chain Dive</title><item><title>Port update</title><link>https://www.supplychaindive.com/news/port-update/</link><description><![CDATA[<p>Global shipping news.</p>]]></description><pubDate>Mon, 23 Nov 2026 10:00:00 +0000</pubDate></item></channel></rss>',
                200
            ),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->getJson('/news/feed')
            ->assertOk()
            ->assertJsonPath('source', 'Supply Chain Dive')
            ->assertJsonPath('items.0.title', 'Port update')
            ->assertJsonPath('items.0.description', 'Global shipping news.');

        $this->actingAs($admin)->getJson('/news/feed')->assertOk();
        Http::assertSentCount(1);
    }

    public function test_feed_sorts_newest_articles_and_returns_at_most_five(): void
    {
        Cache::forget('cargotrace.news.supply_chain_dive');
        Cache::forget('cargotrace.news.supply_chain_dive.last_success');
        $items = '';
        foreach (range(1, 7) as $day) {
            $published = \Illuminate\Support\Carbon::create(2026, 11, $day + 22, 10, 0, 0, 'UTC');
            $items .= '<item><title>Article '.$day.'</title><link>https://www.supplychaindive.com/news/article-'.$day.'/</link><description>Summary</description><pubDate>'.$published->format('D, d M Y H:i:s O').'</pubDate></item>';
        }
        Http::fake([
            'https://www.supplychaindive.com/feeds/news/' => Http::response(
                '<?xml version="1.0"?><rss version="2.0"><channel><title>Supply Chain Dive</title>'.$items.'</channel></rss>',
                200
            ),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->getJson('/news/feed')
            ->assertOk()
            ->assertJsonCount(5, 'items')
            ->assertJsonPath('items.0.title', 'Article 7')
            ->assertJsonPath('items.4.title', 'Article 3');
    }

    public function test_feed_uses_last_successful_cache_when_provider_fails(): void
    {
        Cache::forget('cargotrace.news.supply_chain_dive');
        Cache::put('cargotrace.news.supply_chain_dive.last_success', [
            'ok' => true,
            'stale' => false,
            'source' => 'Supply Chain Dive',
            'feed_url' => 'https://www.supplychaindive.com/feeds/news/',
            'fetched_at' => now()->subHour()->toIso8601String(),
            'items' => [[
                'title' => 'Cached article',
                'url' => 'https://www.supplychaindive.com/news/cached/',
                'description' => 'Saved before the outage.',
                'published_at' => now()->subHours(2)->toIso8601String(),
            ]],
        ], now()->addDay());
        Http::fake([
            'https://www.supplychaindive.com/feeds/news/' => Http::response('', 503),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->getJson('/news/feed')
            ->assertOk()
            ->assertJsonPath('stale', true)
            ->assertJsonPath('items.0.title', 'Cached article');
    }

    public function test_authenticated_user_can_force_refresh_news_cache(): void
    {
        Cache::put('cargotrace.news.supply_chain_dive', ['ok' => true, 'items' => []], now()->addHour());
        Http::fake([
            'https://www.supplychaindive.com/feeds/news/' => Http::response(
                '<?xml version="1.0"?><rss version="2.0"><channel><title>Supply Chain Dive</title><item><title>Fresh article</title><link>https://www.supplychaindive.com/news/fresh/</link><description>Updated.</description><pubDate>Sun, 29 Nov 2026 10:00:00 +0000</pubDate></item></channel></rss>',
                200
            ),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->postJson('/news/refresh')
            ->assertOk()
            ->assertJsonPath('items.0.title', 'Fresh article');
        Http::assertSentCount(1);
    }

    public function test_news_feed_requires_authentication(): void
    {
        $this->getJson('/news/feed')->assertUnauthorized();
    }

    public function test_news_refresh_requires_authentication(): void
    {
        $this->postJson('/news/refresh')->assertUnauthorized();
    }
}
