@extends('layouts.app')
@section('title', 'Configuration')
@section('heading', 'Global Logistics Configuration')
@section('content')
<section class="panel">
    <div class="panel-head"><div><h2>Group Scenario</h2><p class="muted">Scenario settings are configured through the environment.</p></div></div>
    <dl class="info-grid">
        <div><dt>Group</dt><dd>{{ config('cargotrace.scenario.group_name') }}</dd></div>
        <div><dt>Delay threshold</dt><dd>{{ config('cargotrace.scenario.delay_threshold_hours') }} hours</dd></div>
        <div><dt>Main route</dt><dd>{{ config('cargotrace.scenario.main_route') }}</dd></div>
        <div><dt>Main exception</dt><dd>{{ str_replace('_', ' ', config('cargotrace.scenario.main_exception')) }}</dd></div>
        <div><dt>KPI</dt><dd>{{ str_replace('_', ' ', config('cargotrace.scenario.kpi')) }}</dd></div>
    </dl>
</section>
<section class="panel">
    <div class="panel-head"><div><h2>Administration</h2><p class="muted">Manage workspace administration and review account activity.</p></div></div>
    <div class="action-row">
        <a class="btn secondary" href="{{ route('admin.users') }}">Manage users</a>
        <a class="btn secondary" href="{{ route('admin.audit-logs') }}">View audit logs</a>
        <a class="btn secondary" href="{{ route('admin.carriers') }}">Manage carriers</a>
        <a class="btn secondary" href="{{ route('admin.locations') }}">Manage locations</a>
    </div>
</section>
@endsection
