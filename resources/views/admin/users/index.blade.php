@extends('admin.layout')
@section('title', 'Players')
@section('heading', 'Players')

@section('content')
{{-- Search --}}
<form method="GET" action="{{ route('admin.users') }}" class="flex gap-2 mb-4">
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Search username or email…"
           class="flex-1 bg-card border border-border rounded px-3 py-1.5 text-sm text-slate-200
                  focus:outline-none focus:border-green/50 placeholder-muted">
    <button class="bg-green/10 border border-green/30 text-green px-4 py-1.5 rounded text-sm hover:bg-green/20 transition">
        Search
    </button>
    @if(request('search'))
        <a href="{{ route('admin.users') }}" class="border border-border px-3 py-1.5 rounded text-sm text-muted hover:text-slate-200 transition">
            Clear
        </a>
    @endif
</form>

<div class="bg-card border border-border rounded-lg overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-panel border-b border-border text-muted text-xs">
                <th class="text-left px-4 py-2.5">Player</th>
                <th class="text-left px-4 py-2.5">Email</th>
                <th class="text-center px-4 py-2.5">Level</th>
                <th class="text-right px-4 py-2.5">XP Total</th>
                <th class="text-center px-4 py-2.5">Streak</th>
                <th class="text-center px-4 py-2.5">Joined</th>
                <th class="px-4 py-2.5"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($users as $user)
            <tr class="hover:bg-panel/40 transition {{ str_starts_with($user->email, 'banned_') ? 'opacity-50' : '' }}">
                <td class="px-4 py-2.5 font-medium">
                    <a href="{{ route('admin.users.show', $user) }}" class="text-green hover:underline">
                        {{ $user->username }}
                    </a>
                    @if(str_starts_with($user->email, 'banned_'))
                        <span class="ml-1 text-xs text-red">[banned]</span>
                    @endif
                </td>
                <td class="px-4 py-2.5 text-muted text-xs">{{ $user->email }}</td>
                <td class="px-4 py-2.5 text-center text-gold">{{ $user->level }}</td>
                <td class="px-4 py-2.5 text-right">{{ number_format($user->xp_total) }}</td>
                <td class="px-4 py-2.5 text-center text-muted">🔥 {{ $user->streak_current }}</td>
                <td class="px-4 py-2.5 text-center text-muted text-xs">{{ $user->created_at->format('d M Y') }}</td>
                <td class="px-4 py-2.5 text-right">
                    <a href="{{ route('admin.users.show', $user) }}"
                       class="text-xs text-muted hover:text-green transition">View →</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-8 text-center text-muted">No players found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $users->links() }}
</div>
@endsection
