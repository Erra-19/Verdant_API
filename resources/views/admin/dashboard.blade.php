@extends('admin.layout')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
{{-- Stat Cards --}}
<div class="grid grid-cols-3 gap-4 mb-6">
    @php
        $cards = [
            ['label' => 'Total Players',    'value' => number_format($stats['total_users']),    'color' => 'text-green',  'icon' => '👥'],
            ['label' => 'Active Quests',    'value' => number_format($stats['active_quests']),  'color' => 'text-gold',   'icon' => '📋'],
            ['label' => 'Board Quests',     'value' => number_format($stats['board_quests']),   'color' => 'text-gold',   'icon' => '🗺'],
            ['label' => 'XP Awarded Today', 'value' => number_format($stats['xp_today']),       'color' => 'text-green',  'icon' => '⭐'],
            ['label' => 'Treasury XP',      'value' => number_format($stats['treasury_total']), 'color' => 'text-gold',   'icon' => '🏦'],
            ['label' => 'Banned Users',     'value' => number_format($stats['banned_users']),   'color' => 'text-red',    'icon' => '🚫'],
        ];
    @endphp
    @foreach($cards as $card)
        <div class="bg-card border border-border rounded-lg p-4">
            <div class="flex items-center justify-between mb-1">
                <span class="text-muted text-xs">{{ $card['label'] }}</span>
                <span class="text-lg">{{ $card['icon'] }}</span>
            </div>
            <div class="text-2xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-2 gap-4">
    {{-- Recent Players --}}
    <div class="bg-card border border-border rounded-lg p-4">
        <h2 class="text-sm font-semibold text-slate-300 mb-3">Recent Players</h2>
        <table class="w-full text-xs">
            <thead>
                <tr class="text-muted border-b border-border">
                    <th class="text-left pb-2">Username</th>
                    <th class="text-left pb-2">Level</th>
                    <th class="text-right pb-2">XP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach($recentUsers as $u)
                <tr class="hover:bg-panel/50">
                    <td class="py-1.5">
                        <a href="{{ route('admin.users.show', $u) }}" class="text-green hover:underline">
                            {{ $u->username }}
                        </a>
                    </td>
                    <td class="py-1.5 text-gold">Lv {{ $u->level }}</td>
                    <td class="py-1.5 text-right text-muted">{{ number_format($u->xp_total) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        <a href="{{ route('admin.users') }}" class="block text-center text-xs text-muted hover:text-green mt-3 transition">
            View all players →
        </a>
    </div>

    {{-- Recent XP Transactions --}}
    <div class="bg-card border border-border rounded-lg p-4">
        <h2 class="text-sm font-semibold text-slate-300 mb-3">Recent XP Events</h2>
        <table class="w-full text-xs">
            <thead>
                <tr class="text-muted border-b border-border">
                    <th class="text-left pb-2">Player</th>
                    <th class="text-left pb-2">Source</th>
                    <th class="text-right pb-2">XP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach($recentXp as $tx)
                <tr class="hover:bg-panel/50">
                    <td class="py-1.5 text-green">{{ $tx->user?->username ?? '—' }}</td>
                    <td class="py-1.5 text-muted">{{ $tx->source }}</td>
                    <td class="py-1.5 text-right {{ $tx->amount >= 0 ? 'text-green' : 'text-red' }}">
                        {{ $tx->amount >= 0 ? '+' : '' }}{{ number_format($tx->amount) }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
