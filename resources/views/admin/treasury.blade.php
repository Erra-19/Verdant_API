@extends('admin.layout')
@section('title', 'Treasury')
@section('heading', 'Guild Treasury')

@section('content')
{{-- Total --}}
<div class="bg-card border border-gold/30 rounded-lg px-5 py-4 mb-6 flex items-center gap-4">
    <span class="text-3xl">🏦</span>
    <div>
        <p class="text-xs text-muted">Total Treasury Balance</p>
        <p class="text-3xl font-bold text-gold">{{ number_format($total) }} <span class="text-base font-normal text-muted">XP</span></p>
    </div>
</div>

<div class="bg-card border border-border rounded-lg overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-panel border-b border-border text-muted text-xs">
                <th class="text-left px-4 py-2.5">Quest</th>
                <th class="text-right px-4 py-2.5">XP Collected</th>
                <th class="text-right px-4 py-2.5">Date</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($entries as $entry)
            <tr class="hover:bg-panel/40 transition">
                <td class="px-4 py-2.5">
                    <div class="text-slate-200">{{ $entry->questAssignment?->quest?->title ?? 'Unknown Quest' }}</div>
                    <div class="text-xs text-muted mt-0.5">Assignment #{{ $entry->quest_assignment_id }}</div>
                </td>
                <td class="px-4 py-2.5 text-right text-gold font-semibold">
                    +{{ number_format($entry->xp_amount) }}
                </td>
                <td class="px-4 py-2.5 text-right text-muted text-xs">
                    {{ $entry->created_at->format('d M Y H:i') }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="px-4 py-8 text-center text-muted">No treasury entries yet.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $entries->links() }}
</div>
@endsection
