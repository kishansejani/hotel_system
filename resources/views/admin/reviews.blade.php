@extends('layouts.admin', ['title' => 'Reviews'])

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card h-fit p-6 text-center">
        <div class="text-5xl font-bold">{{ $avg ?: '–' }}</div>
        <div class="mt-1 text-2xl text-saffron-400">{{ str_repeat('★', (int) round($avg)) }}<span class="text-stone-200">{{ str_repeat('★', 5 - (int) round($avg)) }}</span></div>
        <div class="text-sm text-stone-500">{{ $count }} reviews</div>
        <div class="mt-5 space-y-1.5">
            @for ($s = 5; $s >= 1; $s--)
                @php $c = $distribution[$s] ?? 0; @endphp
                <div class="flex items-center gap-2 text-sm">
                    <span class="w-6 text-right">{{ $s }}★</span>
                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-stone-100"><div class="h-full bg-saffron-400" style="width: {{ $count ? $c / $count * 100 : 0 }}%"></div></div>
                    <span class="w-6 text-stone-500">{{ $c }}</span>
                </div>
            @endfor
        </div>
    </div>

    <div class="space-y-3 lg:col-span-2">
        @forelse ($reviews as $r)
            <div class="card p-4">
                <div class="flex items-center justify-between">
                    <span class="text-lg text-saffron-400">{{ str_repeat('★', $r->rating) }}<span class="text-stone-200">{{ str_repeat('★', 5 - $r->rating) }}</span></span>
                    <span class="text-xs text-stone-500">{{ $r->diningTable?->name }} · {{ $r->created_at->diffForHumans() }}</span>
                </div>
                @if ($r->comment)<p class="mt-2 text-sm text-stone-700">{{ $r->comment }}</p>@endif
                @if ($r->customer_name)<p class="mt-1 text-xs font-semibold text-stone-500">— {{ $r->customer_name }}</p>@endif
            </div>
        @empty
            <div class="card p-8 text-center text-stone-500">No reviews yet.</div>
        @endforelse
        {{ $reviews->links() }}
    </div>
</div>
@endsection
