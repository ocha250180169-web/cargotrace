@extends('layouts.app')
@section('title', 'Audit Log')
@section('heading', 'Audit Log')
@section('content')
<section class="panel">
    <div class="panel-head"><div><h3>Change History</h3><p class="muted">Actor, action, entity and timestamp for important changes.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Time</th><th>Actor</th><th>Action</th><th>Entity</th><th>Changes</th></tr></thead><tbody>
    @forelse($logs as $log)
    <tr><td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->actor?->email ?? 'System' }}</td><td>{{ $log->action }}</td><td>{{ class_basename($log->entity_type) }} #{{ $log->entity_id ?? '—' }}</td><td><details><summary>View</summary><pre>{{ json_encode(['before' => $log->before, 'after' => $log->after], JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
    @empty<tr><td colspan="5" class="empty"><x-ship-illustration class="empty-ship" /><span>No audit entries yet.</span></td></tr>@endforelse
    </tbody></table></div>
    <div class="pagination">{{ $logs->links() }}</div>
</section>
@endsection
