@extends('layouts.admin', ['title' => 'Menu & Prices'])

@section('actions')
    <a href="{{ route('admin.menu.create') }}" class="btn-primary btn-sm">+ Add item</a>
@endsection

@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <input name="q" value="{{ request('q') }}" placeholder="Search item…" class="input w-56">
    <select name="category" class="input w-48" onchange="this.form.submit()">
        <option value="">All categories</option>
        @foreach ($categories as $c)
            <option value="{{ $c->id }}" @selected(request('category') == $c->id)>{{ $c->name }}</option>
        @endforeach
    </select>
    <button class="btn-light">Filter</button>
</form>

<div class="card overflow-x-auto">
    <table class="table-basic">
        <thead><tr><th>Item</th><th>Category</th><th>Price</th><th>Stock</th><th>Available</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $item)
            <tr x-data="{ on: {{ $item->is_available ? 'true' : 'false' }} }">
                <td>
                    <div class="flex items-center gap-3">
                        <div class="grid size-11 shrink-0 place-items-center overflow-hidden rounded-lg bg-stone-100">
                            @if ($item->image_url)<img src="{{ $item->image_url }}" class="size-full object-cover">@else 🍽️ @endif
                        </div>
                        <div>
                            <div class="flex items-center gap-1.5 font-semibold">
                                <span class="size-2 rounded-full {{ $item->is_veg ? 'bg-green-600' : 'bg-red-600' }}"></span>{{ $item->name }}
                            </div>
                            <div class="text-xs text-stone-500">{{ collect([$item->prep_time, $item->spice_level])->filter()->implode(' · ') }}</div>
                        </div>
                    </div>
                </td>
                <td>{{ $item->category->name }}</td>
                <td class="font-semibold">{{ \App\Models\Setting::money($item->price) }}</td>
                <td>
                    @if (is_null($item->stock)) <span class="text-stone-400">∞</span>
                    @else <span class="{{ $item->isLowStock() ? 'font-semibold text-red-600' : '' }}">{{ $item->stock }}</span>
                    @endif
                </td>
                <td>
                    <button type="button" @click="api(@js(route('admin.menu.toggle', $item)), 'POST').then(r => { on = r.is_available; $store.toast.show(@js($item->name) + (on ? ' is available' : ' is not available')) })"
                            class="relative inline-flex h-6 w-11 items-center rounded-full transition" :class="on ? 'bg-brand-500' : 'bg-stone-300'">
                        <span class="inline-block size-5 rounded-full bg-white shadow transition" :class="on ? 'translate-x-5.5' : 'translate-x-0.5'"></span>
                    </button>
                    <span class="ml-1 text-xs" :class="on ? 'text-brand-700' : 'text-stone-500'" x-text="on ? 'ON' : 'Not available'"></span>
                </td>
                <td class="text-right whitespace-nowrap">
                    <a href="{{ route('admin.menu.edit', $item) }}" class="btn-light btn-sm">Edit</a>
                    <form method="POST" action="{{ route('admin.menu.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete {{ addslashes($item->name) }}?')">
                        @csrf @method('DELETE')
                        <button class="btn-sm btn text-red-600 hover:bg-red-50">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-stone-500">No items yet. <a href="{{ route('admin.menu.create') }}" class="text-brand-600 underline">Add your first dish</a>.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection
