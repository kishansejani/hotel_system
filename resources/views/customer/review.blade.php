@extends('layouts.customer', ['title' => 'Review', 'back' => true])

@section('content')
<div class="px-4">
    @if (session('reviewed'))
        <div class="card p-8 text-center">
            <div class="text-6xl">🙏</div>
            <h1 class="mt-4 font-display text-2xl font-bold">Thank you!</h1>
            <p class="mt-2 text-stone-500">Your feedback helps us get better.</p>
            @if (session('reviewed') >= 4 && $googleUrl)
                <p class="mt-6 text-sm text-stone-600">Glad you enjoyed it! Would you share it on Google?</p>
                <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="btn mt-3 w-full bg-white py-3.5 text-stone-800 ring-1 ring-stone-300">
                    <svg class="size-5" viewBox="0 0 48 48"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                    Review on Google
                </a>
            @endif
            <a href="{{ route('customer.welcome', $table) }}" class="btn-light mt-3 w-full">Back to home</a>
        </div>
    @else
        <form method="POST" action="{{ route('customer.review.store', $table) }}" x-data="{ rating: 0, hover: 0 }" class="card p-6 text-center">
            @csrf
            <div class="text-5xl">😋</div>
            <h1 class="mt-3 font-display text-2xl font-bold">How was your meal?</h1>
            <p class="text-sm text-stone-500">Tap a star to rate</p>

            <div class="mt-5 flex justify-center gap-1.5" @mouseleave="hover = 0">
                @for ($i = 1; $i <= 5; $i++)
                    <button type="button" @click="rating = {{ $i }}" @mouseenter="hover = {{ $i }}" class="text-5xl transition active:scale-90"
                            :class="(hover || rating) >= {{ $i }} ? 'text-saffron-400' : 'text-stone-200'">★</button>
                @endfor
            </div>
            <p class="mt-2 h-5 text-sm font-semibold text-saffron-600" x-text="['', 'Poor', 'Okay', 'Good', 'Great', 'Excellent!'][hover || rating]"></p>
            <input type="hidden" name="rating" :value="rating">

            <div x-show="rating" x-cloak x-transition class="mt-4 space-y-3 text-left">
                <textarea name="comment" rows="3" maxlength="1000" class="input" placeholder="Tell us more (optional)"></textarea>
                <input name="customer_name" maxlength="80" class="input" placeholder="Your name (optional)">
                <button class="btn-primary w-full py-3.5">Submit review</button>
            </div>
        </form>
        @if ($googleUrl)
            <a href="{{ $googleUrl }}" target="_blank" rel="noopener" class="mt-4 block text-center text-sm font-semibold text-stone-500">Review us on Google ↗</a>
        @endif
    @endif
</div>
@endsection
