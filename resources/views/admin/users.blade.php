@extends('layouts.app')
@section('title', 'User Management')
@section('heading', 'User Management')
@section('content')
<section class="panel">
    <div class="panel-head"><div><h3>Accounts & Roles</h3><p class="muted">Administer access for customers and logistics staff.</p></div></div>
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Current Role</th><th>Update Role</th></tr></thead><tbody>
    @forelse($users as $user)
    <tr><td><b>{{ $user->name }}</b></td><td>{{ $user->email }}</td><td><span class="role-badge role-{{ strtolower($user->role) }}">{{ ucfirst($user->role) }}</span></td><td>
        <form class="mini-form" method="POST" action="{{ route('admin.users.role', $user) }}">@csrf @method('PATCH')
            <select name="role" aria-label="Role for {{ $user->email }}">@foreach(['admin','operator','customer'] as $role)<option value="{{ $role }}" @selected($user->role === $role)>{{ ucfirst($role) }}</option>@endforeach</select>
            <button class="btn tiny secondary">Save</button>
        </form>
    </td></tr>
    @empty
        <tr><td colspan="4" class="empty"><x-ship-illustration class="empty-ship" /><span>No user accounts are available.</span></td></tr>
    @endforelse
    </tbody></table></div>
    <div class="pagination">{{ $users->links() }}</div>
</section>
@endsection
