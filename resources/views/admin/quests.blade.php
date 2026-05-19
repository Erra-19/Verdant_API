@extends('admin.layout')
@section('title', 'Board Quests')
@section('heading', 'Board Quests')

@section('content')
{{-- Status filter --}}
<div class="flex gap-2 mb-4">
    @foreach(['active' => 'Active', 'submitted' => 'Submitted', 'completed' => 'Completed', 'abandoned' => 'Abandoned'] as $val => $label)
        <a href="{{ route('admin.quests', ['status' => $val]) }}"
           class="text-xs px-3 py-1.5 rounded border transition
                  {{ request('status', 'active') === $val
                     ? 'bg-green/10 border-green/40 text-green'
                     : 'border-border text-muted hover:text-slate-200 hover:border-border/80' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

<div class="bg-card border border-border rounded-lg overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-panel border-b border-border text-muted text-xs">
                <th class="text-left px-4 py-2.5">Title</th>
                <th class="text-left px-4 py-2.5">Category</th>
                <th class="text-center px-4 py-2.5">Rank</th>
                <th class="text-left px-4 py-2.5">Poster</th>
                <th class="text-center px-4 py-2.5">Status</th>
                <th class="text-center px-4 py-2.5">Posted</th>
                <th class="px-4 py-2.5"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            @forelse($quests as $quest)
            <tr class="hover:bg-panel/40 transition">
                <td class="px-4 py-2.5">
                    <div class="font-medium text-slate-200">{{ Str::limit($quest->title, 50) }}</div>
                    @if($quest->deadline)
                        <div class="text-xs text-muted mt-0.5">⏰ {{ $quest->deadline->format('d M Y') }}</div>
                    @endif
                </td>
                <td class="px-4 py-2.5 text-muted text-xs">{{ $quest->category?->name ?? '—' }}</td>
                <td class="px-4 py-2.5 text-center">
                    <span class="text-xs font-bold px-2 py-0.5 rounded
                        {{ match($quest->rank) {
                            'S' => 'bg-gold/10 text-gold',
                            'A' => 'bg-red/10 text-red',
                            'B' => 'bg-purple-500/10 text-purple-400',
                            'C' => 'bg-blue-500/10 text-blue-400',
                            default => 'bg-border text-muted' } }}">
                        {{ $quest->rank }}
                    </span>
                </td>
                <td class="px-4 py-2.5 text-xs text-green">{{ $quest->creator?->username ?? '—' }}</td>
                <td class="px-4 py-2.5 text-center">
                    <span class="text-xs px-2 py-0.5 rounded
                        {{ match($quest->status) {
                            'active'    => 'bg-green/10 text-green',
                            'submitted' => 'bg-gold/10 text-gold',
                            'completed' => 'bg-blue-500/10 text-blue-400',
                            default     => 'bg-border text-muted' } }}">
                        {{ $quest->status }}
                    </span>
                </td>
                <td class="px-4 py-2.5 text-center text-muted text-xs">
                    {{ $quest->created_at->format('d M Y') }}
                </td>
                <td class="px-4 py-2.5 text-right">
                    @if($quest->status === 'active')
                    <form method="POST" action="{{ route('admin.quests.remove', $quest) }}"
                          onsubmit="return confirm('Remove this quest from the board?')">
                        @csrf
                        <button class="text-xs text-red hover:text-red-dark transition">Remove</button>
                    </form>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="px-4 py-8 text-center text-muted">No quests found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $quests->links() }}
</div>
@endsection
