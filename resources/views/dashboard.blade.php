@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard Overview')
@section('content')
@php
    $metricCards = [
        [
            'label' => 'Total Shipments',
            'value' => number_format($stats['total']),
            'change' => $stats['changes']['total'],
            'note' => 'Compared with previous period',
            'icon' => 'shipments',
            'tone' => 'blue',
            'increase_is_good' => true,
        ],
        [
            'label' => 'On-Time Delivery',
            'value' => number_format($stats['on_time_rate'], 1).'%',
            'change' => $stats['changes']['on_time_rate'],
            'note' => 'Of delivered shipments',
            'icon' => 'ontime',
            'tone' => 'green',
            'increase_is_good' => true,
        ],
        [
            'label' => 'Delayed',
            'value' => number_format($stats['delayed_rate'], 1).'%',
            'change' => $stats['changes']['delayed_rate'],
            'note' => 'Share of selected shipments',
            'icon' => 'delayed',
            'tone' => 'orange',
            'increase_is_good' => false,
        ],
        [
            'label' => 'Exceptions',
            'value' => number_format($stats['exceptions']),
            'change' => $stats['changes']['exceptions'],
            'note' => 'Open exceptions in this period',
            'icon' => 'exceptions',
            'tone' => 'purple',
            'increase_is_good' => false,
        ],
    ];
    $statusTotal = $statusBreakdown->sum('total');
    $trendTotal = $shipmentTrend->sum('delivered') + $shipmentTrend->sum('in_transit');
    $deliveredStatus = $statusBreakdown->firstWhere('label', 'Delivered');
    $deliveredShare = $statusTotal ? round(($deliveredStatus['total'] / $statusTotal) * 100) : 0;
@endphp
<section class="dashboard-welcome-banner">
    <img class="dashboard-welcome-photo" src="{{ asset('images/ship-hero.jpg') }}" alt="" loading="lazy" aria-hidden="true">
    <div class="dashboard-welcome-content">
        <span class="eyebrow light-text">CARGOTRACE OPERATIONS</span>
        <h2>Welcome back, {{ auth()->user()->name }}</h2>
        <p>Here’s your shipment activity for the selected period.</p>
        <form class="period-filter" id="dashboard-period-form" method="GET" action="{{ route('dashboard') }}">
            <label for="dashboard-period">Date range</label>
            <select id="dashboard-period" name="period" aria-label="Filter dashboard period">
                <option value="7" @selected($periodDays === 7)>Last 7 Days</option>
                <option value="30" @selected($periodDays === 30)>Last 30 Days</option>
                <option value="90" @selected($periodDays === 90)>Last 90 Days</option>
            </select>
            <noscript><button class="btn primary tiny" type="submit">Apply</button></noscript>
        </form>
    </div>
</section>

<section class="stats-grid dashboard-stat-grid" aria-label="Shipment statistics">
    @foreach($metricCards as $metric)
        @php
            $change = $metric['change'];
            $isGood = $change !== null && ($metric['increase_is_good'] ? $change >= 0 : $change <= 0);
        @endphp
        <article class="stat-card dashboard-stat-card {{ $metric['tone'] }}">
            <span class="stat-icon {{ $metric['tone'] }}" aria-hidden="true">
                @if($metric['icon'] === 'shipments')
                    <svg viewBox="0 0 24 24"><path d="M3 7h12v10H3zM15 10h4l2 3v4h-6zM7 17a2 2 0 1 0 4 0m7 0a2 2 0 1 0 4 0"/></svg>
                @elseif($metric['icon'] === 'ontime')
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2m-8 1 2 2 4-4"/></svg>
                @elseif($metric['icon'] === 'delayed')
                    <svg viewBox="0 0 24 24"><path d="M12 3 2.8 20h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
                @else
                    <svg viewBox="0 0 24 24"><path d="M12 3 20 6v5c0 5-3.4 8.2-8 10-4.6-1.8-8-5-8-10V6l8-3Z"/><path d="M12 8v5m0 3h.01"/></svg>
                @endif
            </span>
            <small>{{ $metric['label'] }}</small>
            <strong>{{ $metric['value'] }}</strong>
            @if($change === null)
                <span class="metric-change neutral">New this period</span>
            @else
                <span class="metric-change {{ $isGood ? 'good' : 'bad' }}">
                    {{ $change > 0 ? '+' : '' }}{{ number_format($change, 1) }}% <span>vs previous period</span>
                </span>
            @endif
            <em>{{ $metric['note'] }}</em>
        </article>
    @endforeach
</section>
<section class="panel">
    <div class="panel-head"><div><h2>Group KPI: {{ $kpiLabel }}</h2><p class="muted">Configured scenario KPI</p></div><strong>{{ $kpiValue }}</strong></div>
</section>

<section class="dashboard-charts" id="reports" aria-label="Shipment reports">
    <div class="panel chart-panel trend-panel">
        <div class="panel-head">
            <div><h3>Shipment Trend</h3><p class="muted">Delivered and in-transit updates by day</p></div>
        </div>
        <div class="chart-canvas-wrap">
            <canvas id="trendChart" aria-label="Daily delivered and in-transit shipments"></canvas>
            @if($trendTotal === 0)
                <div class="chart-empty-state"><x-ship-illustration class="empty-ship" /><span>No tracking activity for this period yet.</span></div>
            @endif
        </div>
    </div>
    <div class="panel chart-panel status-panel">
        <div class="panel-head">
            <div><h3>Shipment by Status</h3><p class="muted">Current shipment distribution for this period</p></div>
        </div>
        <div class="status-chart-layout">
            <div class="status-donut-wrap">
                <canvas id="statusChart" aria-label="Shipment status distribution"></canvas>
                <div class="status-center-label" aria-hidden="true"><strong>{{ $deliveredShare }}%</strong><small>Delivered</small></div>
            </div>
            <ul class="status-legend">
                @foreach($statusBreakdown as $status)
                    @php($share = $statusTotal ? round(($status['total'] / $statusTotal) * 100) : 0)
                    <li>
                        <span class="status-legend-label"><i style="--legend-color: {{ $status['color'] }}"></i>{{ $status['label'] }}</span>
                        <b>{{ $share }}%</b>
                    </li>
                @endforeach
            </ul>
            @if($statusTotal === 0)
                <div class="chart-empty-state status-empty-state"><x-ship-illustration class="empty-ship" /><span>No shipment data for this period yet.</span></div>
            @endif
        </div>
    </div>
</section>

<section class="dashboard-lower-grid">
    <div class="panel recent-shipments-panel">
        <div class="panel-head">
            <div><h3>Recent Shipments</h3><p class="muted">Five latest shipments in this period</p></div>
            <a class="text-link" href="{{ route('shipments.index') }}">View all →</a>
        </div>
        <div class="table-wrap">
            <table class="recent-shipments-table">
                <thead><tr><th>Shipment</th><th>Customer</th><th>Route</th><th>Status</th><th>ETA</th><th></th></tr></thead>
                <tbody>
                @forelse($shipments as $s)
                    <tr>
                        <td><span class="shipment-number-with-icon"><x-ship-illustration class="shipment-row-ship" /><b>{{ $s->shipment_number }}</b></span></td>
                        <td>{{ $s->customer->name }}</td>
                        <td>{{ $s->origin->city }} → {{ $s->destination->city }}</td>
                        <td><span class="status {{ strtolower($s->current_status) }}">{{ str_replace('_', ' ', $s->current_status) }}</span></td>
                        <td>{{ $s->expected_arrival->format('d M Y') }}</td>
                        <td><a class="text-link" href="{{ route('shipments.show', $s) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty"><x-ship-illustration class="empty-ship" /><span>No shipments found for this period.</span></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="panel news-panel">
        <div class="panel-head">
            <div><h3>Logistics News</h3><p class="muted">The latest supply-chain headlines</p></div>
            <form id="news-refresh-form" method="POST" action="{{ route('news.refresh') }}">
                @csrf
                <button class="btn secondary tiny news-refresh-button" type="submit" aria-label="Refresh logistics news">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M6.1 9a7 7 0 0 1 11.6-2L20 12M4 12l2.3 5a7 7 0 0 0 11.6-2"/></svg>
                    Refresh
                </button>
            </form>
        </div>
        <div id="news-feed" class="news-feed" aria-live="polite" data-refresh-minutes="{{ max(1, (int) config('cargotrace.news.cache_minutes', 30)) }}">
            <p class="muted">Loading the latest news…</p>
        </div>
        <template id="ship-empty-illustration"><x-ship-illustration class="empty-ship" /></template>
        <div class="news-attribution">Source: <a id="news-source" href="https://www.supplychaindive.com/news/" target="_blank" rel="noopener noreferrer">Supply Chain Dive</a></div>
        <small id="news-updated" class="news-updated" role="status"></small>
    </div>
</section>

<section class="dashboard-extras" id="network-map-section" aria-label="Additional logistics reports">
    <div class="panel map-panel">
        <div class="panel-head">
            <div><h3>Global Shipment Map</h3><p class="muted">Active routes and latest reported locations</p></div>
            <span class="live-badge"><i></i> Live data</span>
        </div>
        <div id="network-map" class="map" role="img" aria-label="Map of active shipment routes"></div>
        <div class="map-meta"><div class="map-legend"><span><i class="legend-origin"></i>Origin</span><span><i class="legend-current"></i>Last update</span><span><i class="legend-destination"></i>Destination</span></div><small id="map-updated">Loading map data…</small></div>
    </div>
    <div class="panel chart-panel carrier-chart">
        <div class="panel-head"><div><h3>Shipment by Carrier</h3><p class="muted">Shipments currently assigned to each carrier</p></div></div>
        <div class="chart-canvas-wrap"><canvas id="carrierChart" aria-label="Shipments grouped by carrier"></canvas></div>
    </div>
</section>
@endsection
@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="{{ asset('js/cargotrace-map.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const trendLabels = @json($shipmentTrend->pluck('label')->values());
new Chart(document.getElementById('trendChart'), {
    type: 'line',
    data: {
        labels: trendLabels,
        datasets: [
            {
                label: 'Delivered',
                data: @json($shipmentTrend->pluck('delivered')->values()),
                borderColor: '#10b981',
                backgroundColor(context) {
                    const { chart } = context;
                    if (!chart.chartArea) return 'rgba(16, 185, 129, .12)';
                    const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(16, 185, 129, .24)');
                    gradient.addColorStop(1, 'rgba(16, 185, 129, 0)');
                    return gradient;
                },
                borderWidth: 3,
                fill: true,
                tension: .38,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointBackgroundColor: '#10b981'
            },
            {
                label: 'In Transit',
                data: @json($shipmentTrend->pluck('in_transit')->values()),
                borderColor: '#14b8a6',
                backgroundColor(context) {
                    const { chart } = context;
                    if (!chart.chartArea) return 'rgba(20, 184, 166, .10)';
                    const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
                    gradient.addColorStop(0, 'rgba(20, 184, 166, .20)');
                    gradient.addColorStop(1, 'rgba(20, 184, 166, 0)');
                    return gradient;
                },
                borderWidth: 3,
                fill: true,
                tension: .38,
                pointRadius: 3,
                pointHoverRadius: 5,
                pointBackgroundColor: '#14b8a6'
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { intersect: false, mode: 'index' },
        scales: {
            y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#edf1f7' } },
            x: { grid: { display: false }, ticks: { maxTicksLimit: 7, maxRotation: 0 } }
        },
        plugins: { legend: { position: 'top', align: 'start', labels: { usePointStyle: true, boxWidth: 7, boxHeight: 7 } } }
    }
});
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: @json($statusBreakdown->pluck('label')->values()),
        datasets: [{
            data: @json($statusBreakdown->pluck('total')->values()),
            backgroundColor: @json($statusBreakdown->pluck('color')->values()),
            borderWidth: 0,
            hoverOffset: 4
        }]
    },
    options: { responsive: true, maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('carrierChart'), {
    type: 'bar',
    data: { labels: @json($byCarrier->keys()), datasets: [{ label: 'Shipments', data: @json($byCarrier->values()), backgroundColor: '#0f766e', borderRadius: 5 }] },
    options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});

const periodForm = document.getElementById('dashboard-period-form');
document.getElementById('dashboard-period').addEventListener('change', () => periodForm.submit());

const networkMap = L.map('network-map', { minZoom: 2 }).setView([20, 0], 2);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19
}).addTo(networkMap);
const routeLayer = L.layerGroup().addTo(networkMap);
const mapUpdated = document.getElementById('map-updated');

function renderNetworkMap(shipments, fit = false) {
    window.CargoTraceMap.renderShipments(networkMap, shipments, routeLayer, fit);
}

async function refreshNetworkMap(fit = false) {
    try {
        const response = await fetch(@json(route('dashboard.map-data')), { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(`Map request failed (${response.status}).`);
        const payload = await response.json();
        renderNetworkMap(payload.data || [], fit);
        mapUpdated.textContent = `Updated ${new Date().toLocaleTimeString()}`;
    } catch (error) {
        mapUpdated.textContent = error.message || 'Map data is temporarily unavailable.';
    }
}

renderNetworkMap(@json($mapShipments), true);
refreshNetworkMap();
setInterval(() => refreshNetworkMap(), 60000);

const newsContainer = document.getElementById('news-feed');
const newsSource = document.getElementById('news-source');
const newsUpdated = document.getElementById('news-updated');
const newsRefreshForm = document.getElementById('news-refresh-form');
const newsRefreshButton = newsRefreshForm.querySelector('button');
const relativeTime = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });

function formatRelativeTime(value) {
    if (!value) return 'Publication time unavailable';
    const seconds = (new Date(value).getTime() - Date.now()) / 1000;
    const units = [
        ['year', 31536000],
        ['month', 2592000],
        ['week', 604800],
        ['day', 86400],
        ['hour', 3600],
        ['minute', 60],
        ['second', 1]
    ];
    const [unit, duration] = units.find(([, size]) => Math.abs(seconds) >= size) || units[units.length - 1];

    return relativeTime.format(Math.round(seconds / duration), unit);
}

function renderNews(feed) {
    newsContainer.replaceChildren();
    const items = Array.isArray(feed.items) ? feed.items.slice(0, 5) : [];
    if (items.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'empty news-empty-state';
        empty.append(document.getElementById('ship-empty-illustration').content.cloneNode(true));
        const message = document.createElement('span');
        message.textContent = 'Berita tidak tersedia saat ini';
        empty.append(message);
        newsContainer.append(empty);
        return;
    }

    items.forEach(item => {
        const article = document.createElement('a');
        article.className = 'news-item';
        article.href = item.url;
        article.target = '_blank';
        article.rel = 'noopener';
        const title = document.createElement('strong');
        title.textContent = item.title;
        const meta = document.createElement('small');
        const source = document.createElement('span');
        source.className = 'news-source-label';
        source.textContent = feed.source;
        const age = document.createElement('span');
        age.textContent = formatRelativeTime(item.published_at);
        meta.append(source, age);
        article.append(title, meta);
        newsContainer.append(article);
    });
    newsSource.textContent = feed.source;
    newsSource.href = feed.feed_url;
    newsUpdated.textContent = feed.stale ? 'Showing the most recently cached headlines.' : `Updated ${new Date(feed.fetched_at).toLocaleTimeString()}`;
}

async function loadNews(refresh = false) {
    if (refresh) {
        newsRefreshButton.disabled = true;
        newsRefreshButton.classList.add('is-loading');
    }
    try {
        const headers = { Accept: 'application/json' };
        const options = { headers };
        let url = @json(route('news.feed'));
        if (refresh) {
            options.method = 'POST';
            headers['X-CSRF-TOKEN'] = newsRefreshForm.querySelector('input[name="_token"]').value;
            url = newsRefreshForm.action;
        }
        const response = await fetch(url, options);
        const feed = await response.json();
        if (!response.ok || !feed.ok) throw new Error(feed.message || `News request failed (${response.status}).`);
        renderNews(feed);
    } catch (error) {
        if (!newsContainer.querySelector('.news-item')) {
            newsContainer.replaceChildren();
            const message = document.createElement('div');
            message.className = 'empty news-empty-state';
            message.append(document.getElementById('ship-empty-illustration').content.cloneNode(true));
            const text = document.createElement('span');
            text.className = 'news-error';
            text.textContent = 'Berita tidak tersedia saat ini';
            message.append(text);
            newsContainer.append(message);
        }
        newsUpdated.textContent = error.message || 'Berita tidak tersedia saat ini';
    } finally {
        if (refresh) {
            newsRefreshButton.disabled = false;
            newsRefreshButton.classList.remove('is-loading');
        }
    }
}

newsRefreshForm.addEventListener('submit', event => {
    event.preventDefault();
    loadNews(true);
});
loadNews();
setInterval(() => loadNews(), Number(newsContainer.dataset.refreshMinutes) * 60 * 1000);
</script>
@endpush
