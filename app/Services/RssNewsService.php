<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class RssNewsService
{
    private const CACHE_KEY = 'cargotrace.news.supply_chain_dive';
    private const STALE_CACHE_KEY = 'cargotrace.news.supply_chain_dive.last_success';

    public function latest(): array
    {
        $cached = Cache::get(self::CACHE_KEY);
        if (is_array($cached)) {
            return $cached;
        }

        return $this->fetchLatest();
    }

    public function refresh(): array
    {
        Cache::forget(self::CACHE_KEY);

        return $this->fetchLatest();
    }

    private function fetchLatest(): array
    {
        try {
            $response = Http::timeout((int) config('cargotrace.news.timeout', 8))
                ->withHeaders(['User-Agent' => 'CargoTrace/1.0 (+shipment visibility dashboard)'])
                ->accept('application/rss+xml, application/xml, text/xml')
                ->get(config('cargotrace.news.feed_url'));
        } catch (ConnectionException) {
            return $this->unavailable();
        }

        if (!$response->successful()) {
            return $this->unavailable();
        }

        $body = $response->body();
        if (strlen($body) > 2_000_000) {
            return $this->unavailable();
        }
        if (stripos($body, '<!DOCTYPE') !== false || stripos($body, '<!ENTITY') !== false) {
            return $this->unavailable();
        }

        $previousErrorMode = libxml_use_internal_errors(true);
        try {
            $feed = simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorMode);
        }

        if (!$feed || !isset($feed->channel->item)) {
            return $this->unavailable();
        }

        $items = [];
        foreach ($feed->channel->item as $item) {
            $title = Str::squish((string) $item->title);
            $url = trim((string) $item->link);
            $description = Str::squish(html_entity_decode(strip_tags((string) $item->description), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $published = strtotime((string) $item->pubDate);

            if ($title === '' || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
                continue;
            }

            $items[] = [
                'title' => Str::limit($title, 180),
                'url' => $url,
                'description' => Str::limit($description, 240),
                'published_at' => $published === false ? null : Carbon::createFromTimestampUTC($published)->toIso8601String(),
            ];

        }

        if ($items === []) {
            return $this->unavailable();
        }

        usort($items, static function (array $first, array $second): int {
            $firstTimestamp = $first['published_at'] ? strtotime($first['published_at']) : 0;
            $secondTimestamp = $second['published_at'] ? strtotime($second['published_at']) : 0;

            return $secondTimestamp <=> $firstTimestamp;
        });
        $items = array_slice($items, 0, 5);
        $result = [
            'ok' => true,
            'stale' => false,
            'source' => trim((string) $feed->channel->title) ?: 'Supply Chain Dive',
            'feed_url' => config('cargotrace.news.feed_url'),
            'fetched_at' => now()->toIso8601String(),
            'items' => $items,
        ];
        Cache::put(self::CACHE_KEY, $result, now()->addMinutes(max(1, (int) config('cargotrace.news.cache_minutes', 30))));
        Cache::put(self::STALE_CACHE_KEY, $result, now()->addDays(7));

        return $result;
    }

    private function unavailable(): array
    {
        $cached = Cache::get(self::STALE_CACHE_KEY);
        if (is_array($cached)) {
            $cached['stale'] = true;

            return $cached;
        }

        return ['ok' => false, 'message' => 'Berita tidak tersedia saat ini'];
    }
}
