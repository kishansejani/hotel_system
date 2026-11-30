<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Staff login'])
</head>
<body class="grid min-h-screen place-items-center bg-brand-900 px-4 font-sans antialiased">
<div class="w-full max-w-sm">
    <div class="mb-8 text-center">
        <div class="mx-auto mb-3 grid size-14 place-items-center rounded-2xl bg-saffron-500 text-3xl">🍽️</div>
        <h1 class="font-display text-3xl font-bold text-white">{{ \App\Models\Setting::get('restaurant_name') }}</h1>
        <p class="text-sm text-brand-200">Staff login · Owner, Kitchen, Waiter</p>
    </div>
    <form method="POST" action="{{ route('login') }}" class="card space-y-4 p-6">
        @csrf
        <div>
            <label class="label" for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input">
        </div>
        <div>
            <label class="label" for="password">Password</label>
            <input id="password" name="password" type="password" required class="input">
        </div>
        @error('email')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        <label class="flex items-center gap-2 text-sm text-stone-600">
            <input type="checkbox" name="remember" class="rounded text-brand-600"> Keep me logged in
        </label>
        <button class="btn-primary w-full py-3">Log in</button>
    </form>
</div>
</body>
</html>
