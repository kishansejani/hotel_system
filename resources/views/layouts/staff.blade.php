<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-stone-950 font-sans text-stone-100 antialiased">
@include('partials.toast')
<header class="flex items-center gap-4 border-b border-white/10 bg-stone-900 px-5 py-3">
    <div class="font-display text-lg font-bold text-saffron-400">{{ \App\Models\Setting::get('restaurant_name') }}</div>
    <div class="text-sm font-semibold text-stone-300">{{ $title }}</div>
    <div class="ml-auto flex items-center gap-4 text-sm">
        @yield('header')
        <span class="text-stone-400">{{ auth()->user()->name }}</span>
        @if (auth()->user()->isOwner())
            <a href="{{ route('admin.dashboard') }}" class="text-stone-300 hover:text-white">Dashboard</a>
        @endif
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="text-saffron-400 hover:text-saffron-100">Log out</button>
        </form>
    </div>
</header>
@yield('content')
@stack('scripts')
</body>
</html>
