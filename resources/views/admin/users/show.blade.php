@extends('admin.layout')
@section('title', $user->username)
@section('heading', 'Player: ' . $user->username)

@section('content')
<div class="flex items-center gap-2 mb-6 text-xs text-muted">
    <a href="{{ route('admin.users') }}" class="hover:text-green transition">Players</a>
    <span>/</span>
    <span class="text-slate-300">{{ $user->username }}</span>
</div>

<div class="grid grid-cols-3 gap-4 mb-6">
    {{-- Profile Card --}}
    <div class="bg-card border border-border rounded-lg p-5 col-span-1">
        <div class="flex items-center gap-3 mb-4">
            @if($user->avatar_url)
                <img src="{{ $user->avatar_url }}" class="w-12 h-12 rounded-full object-cover border border-border">
            @else
                <div class="w-12 h-12 rounded-full bg-panel border border-border flex items-center justify-center text-xl">
                    {{ strtoupper(substr($user->username, 0, 1)) }}
                </div>
            @endif
            <div>
                <div class="font-semibold text-slate-200">{{ $user->username }}</div>
                <div class="text-xs text-muted">{{ $user->email }}</div>
            </div>
        </div>

        <div class="space-y-1.5 text-xs">
            <div class="flex justify-between">
                <span class="text-muted">Level</span>
                <span class="text-gold font-semibold">{{ $user->level }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">XP Total</span>
                <span class="text-green">{{ number_format($user->xp_total) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">XP Current</span>
                <span>{{ number_format($user->xp_current) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Gold</span>
                <span class="text-gold">{{ number_format($user->gold) }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Streak</span>
                <span>🔥 {{ $user->streak_current }} (best: {{ $user->streak_best }})</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Class</span>
                <span>{{ $user->characterClass?->name ?? '—' }}</span>
            </div>
            <div class="flex justify-between">
                <span class="text-muted">Joined</span>
                <span>{{ $user->created_at->format('d M Y') }}</span>
            </div>
        </div>
    </div>

    {{-- Actions --}}
    <div class="col-span-2 flex flex-col gap-4">
        {{-- XP Adjust --}}
        <div class="bg-card border border-border rounded-lg p-5">
            <h2 class="text-sm font-semibold mb-3 text-slate-300">Adjust XP</h2>
            @if($errors->any())
                <div class="bg-red/10 border border-red/30 text-red text-xs rounded px-3 py-2 mb-3">
                    {{ $errors->first() }}
                </div>
            @endif
            <form method="POST" action="{{ route('admin.users.xp', $user) }}" class="flex gap-2 items-end">
                @csrf
                <div class="flex-1">
                    <label class="block text-xs text-muted mb-1">Amount (negative to deduct)</label>
                    <input type="number" name="amount" placeholder="e.g. 500 or -200"
                           class="w-full bg-ink border border-border rounded px-3 py-1.5 text-sm
                                  focus:outline-none focus:border-green/50 text-slate-200">
                </div>
                <div class="flex-1">
                    <label class="block text-xs text-muted mb-1">Note (optional)</label>
                    <input type="text" name="note" placeholder="Reason…"
                           class="w-full bg-ink border border-border rounded px-3 py-1.5 text-sm
                                  focus:outline-none focus:border-green/50 text-slate-200">
                </div>
                <button class="bg-green/10 border border-green/30 text-green px-4 py-1.5 rounded text-sm
                               hover:bg-green/20 transition whitespace-nowrap">
                    Apply XP
                </button>
            </form>
        </div>

        {{-- Danger Zone --}}
        @if(!str_starts_with($user->email, 'banned_'))
        <div class="bg-card border border-red/20 rounded-lg p-5">
            <h2 class="text-sm font-semibold mb-3 text-red">Danger Zone</h2>
            <form method="POST" action="{{ route('admin.users.ban', $user) }}"
                  onsubmit="return confirm('Ban {{ addslashes($user->username) }}? This will revoke all tokens and mark the account as banned.')">
                @csrf
                <button class="bg-red/10 border border-red/30 text-red px-4 py-1.5 rounded text-sm
                               hover:bg-red/20 transition">
                    🚫 Ban Player
                </button>
            </form>
        </div>
        @else
        <div class="bg-card border border-border rounded-lg p-5">
            <span class="text-red text-sm">⚠ This account is banned.</span>
        </div>
        @endif
    </div>
</div>

{{-- XP History --}}
<div class="bg-card border border-border rounded-lg overflow-hidden">
    <div class="px-4 py-3 border-b border-border">
        <h2 class="text-sm font-semibold text-slate-300">Recent XP History</h2>
    </div>
    <table class="w-full text-xs">
        <thead>
            <tr class="bg-panel text-muted border-b border-border">
                <th class="text-left px-4 py-2">Source</th>
                <th class="text-left px-4 py-2">Note</th>
                <th class="text-right px-4 py-2">Amount</th>
                <th class="text-right px-4 py-2">Date</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($xpHistory as $tx)
            <tr class="hover:bg-panel/40">
                <td class="px-4 py-2 text-muted">{{ $tx->source }}</td>
                <td class="px-4 py-2 text-muted">{{ $tx->note ?? '—' }}</td>
                <td class="px-4 py-2 text-right font-semibold {{ $tx->amount >= 0 ? 'text-green' : 'text-red' }}">
                    {{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount) }}
                </td>
                <td class="px-4 py-2 text-right text-muted">{{ $tx->created_at->format('d M Y H:i') }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="px-4 py-6 text-center text-muted">No XP history.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
