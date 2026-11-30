<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-stone-950 font-sans text-stone-100 antialiased">
@include('partials.toast')
<header class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-white/10 bg-stone-900 px-4 py-3 sm:px-5">
    <div class="font-display text-lg font-bold text-saffron-400">{{ \App\Models\Setting::get('restaurant_name') }}</div>
    <div class="text-sm font-semibold text-stone-300">{{ $title }}</div>
    <div class="ml-auto flex flex-wrap items-center gap-3 text-sm sm:gap-4">
        @yield('header')
        <span class="hidden text-stone-400 sm:inline">{{ auth()->user()->name }}</span>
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
