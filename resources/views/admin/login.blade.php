@extends('admin.layout')
@section('title', 'Login')

@section('content')
<div class="min-h-screen flex items-center justify-center bg-ink">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="text-5xl mb-3">⚔</div>
            <h1 class="text-2xl font-bold text-green tracking-widest">VERDANT</h1>
            <p class="text-muted text-sm mt-1">Guild Master Console</p>
        </div>

        <div class="bg-panel border border-border rounded-lg p-6">
            @if($errors->any())
                <div class="bg-red/10 border border-red/30 text-red text-sm rounded px-3 py-2 mb-4">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login.post') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs text-muted mb-1">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus
                           class="w-full bg-card border border-border rounded px-3 py-2 text-sm text-slate-200
                                  focus:outline-none focus:border-green/50 transition placeholder-muted"
                           placeholder="admin@verdant.app">
                </div>
                <div>
                    <label class="block text-xs text-muted mb-1">Password</label>
                    <input type="password" name="password" required
                           class="w-full bg-card border border-border rounded px-3 py-2 text-sm text-slate-200
                                  focus:outline-none focus:border-green/50 transition">
                </div>
                <button type="submit"
                        class="w-full bg-green text-ink font-bold py-2 rounded text-sm
                               hover:bg-green-dark transition tracking-wider">
                    ENTER GUILD HALL
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
