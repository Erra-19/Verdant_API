<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin') — Verdant</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink:    '#0d1117',
                        panel:  '#161b27',
                        card:   '#1e2636',
                        border: '#2a3348',
                        green:  { DEFAULT: '#4ade80', dark: '#22c55e' },
                        gold:   { DEFAULT: '#fbbf24', dark: '#d97706' },
                        red:    { DEFAULT: '#f87171', dark: '#dc2626' },
                        muted:  '#8b9ab0',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-ink text-slate-200 min-h-screen font-mono">

@auth
<div class="flex min-h-screen">
    {{-- Sidebar --}}
    <aside class="w-56 bg-panel border-r border-border flex flex-col shrink-0">
        <div class="px-5 py-5 border-b border-border">
            <span class="text-green font-bold tracking-widest text-lg">⚔ VERDANT</span>
            <p class="text-muted text-xs mt-0.5">Guild Master Console</p>
        </div>
        <nav class="flex-1 py-4 space-y-0.5 px-2">
            @php
                $nav = [
                    ['route' => 'admin.dashboard', 'icon' => '◈', 'label' => 'Dashboard'],
                    ['route' => 'admin.users',     'icon' => '👥', 'label' => 'Players'],
                    ['route' => 'admin.quests',    'icon' => '📋', 'label' => 'Board Quests'],
                    ['route' => 'admin.treasury',  'icon' => '🏦', 'label' => 'Treasury'],
                ];
            @endphp
            @foreach($nav as $item)
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-3 px-3 py-2 rounded text-sm transition
                          {{ request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*')
                             ? 'bg-card text-green font-semibold'
                             : 'text-muted hover:text-slate-200 hover:bg-card' }}">
                    <span>{{ $item['icon'] }}</span>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
        <div class="px-4 py-4 border-t border-border">
            <p class="text-muted text-xs truncate mb-2">{{ auth()->user()->username }}</p>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="text-xs text-red hover:text-red-dark transition">← Logout</button>
            </form>
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-12 border-b border-border flex items-center px-6 gap-3 shrink-0">
            <h1 class="text-sm font-semibold text-slate-300">@yield('heading', 'Dashboard')</h1>
            <div class="ml-auto flex items-center gap-2">
                @if(session('success'))
                    <span class="text-xs bg-green/10 text-green border border-green/30 rounded px-2 py-1">{{ session('success') }}</span>
                @endif
                @if(session('error'))
                    <span class="text-xs bg-red/10 text-red border border-red/30 rounded px-2 py-1">{{ session('error') }}</span>
                @endif
            </div>
        </header>
        <main class="flex-1 p-6 overflow-auto">
            @yield('content')
        </main>
    </div>
</div>
@else
    @yield('content')
@endauth

</body>
</html>
