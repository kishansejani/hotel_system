@extends('layouts.admin', ['title' => 'Tables & QR codes'])

@section('actions')
    <a href="{{ route('admin.tables.print') }}" target="_blank" class="btn-primary btn-sm">🖨 Print all QR codes</a>
@endsection

@section('content')
<form method="POST" action="{{ route('admin.tables.store') }}" class="card mb-6 flex flex-wrap items-end gap-3 p-5">
    @csrf
    <div><label class="label">Table no. (URL code)</label><input name="code" required placeholder="11" class="input w-36" pattern="[A-Za-z0-9_\-]+"></div>
    <div><label class="label">Display name</label><input name="name" placeholder="Table 11 (auto)" class="input w-48"></div>
    <div><label class="label">Seats</label><input name="seats" type="number" min="1" value="4" class="input w-24"></div>
    <input type="hidden" name="is_active" value="1">
    <button class="btn-primary">+ Add table</button>
</form>

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    @foreach ($tables as $t)
        <div class="card p-5 {{ $t->is_active ? '' : 'opacity-60' }}" x-data="{ edit: false }">
            <div class="flex items-start justify-between">
                <div>
                    <div class="text-lg font-bold">{{ $t->name }}</div>
                    <div class="text-xs text-stone-500">{{ $t->seats }} seats · /t/{{ $t->code }}</div>
                </div>
                @if ($t->open_orders_count)
                    <span class="badge bg-saffron-50 text-saffron-600">Occupied</span>
                @else
                    <span class="badge bg-stone-100 text-stone-500">Free</span>
                @endif
            </div>
            <img src="{{ route('admin.tables.qr', $t) }}" alt="QR {{ $t->name }}" class="mx-auto my-4 size-36">
            <div class="flex flex-wrap justify-center gap-2">
                <a href="{{ route('admin.tables.qr', $t) }}?size=800" download="qr-table-{{ $t->code }}.svg" class="btn-light btn-sm">⬇ QR</a>
                <a href="{{ $t->url }}" target="_blank" class="btn-light btn-sm">Open ↗</a>
                <a href="{{ route('admin.tables.show', $t) }}" class="btn-light btn-sm">Orders</a>
                <button @click="edit = !edit" class="btn-light btn-sm">Edit</button>
            </div>
            <form x-show="edit" x-cloak method="POST" action="{{ route('admin.tables.update', $t) }}" class="mt-4 space-y-2 border-t border-stone-100 pt-4">
                @csrf @method('PUT')
                <input name="code" value="{{ $t->code }}" class="input py-1.5" required>
                <input name="name" value="{{ $t->name }}" class="input py-1.5">
                <input name="seats" type="number" value="{{ $t->seats }}" class="input py-1.5">
                <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($t->is_active)> Active</label>
                <p class="text-xs text-amber-700">Changing the code changes the QR – reprint it.</p>
                <div class="flex gap-2">
                    <button class="btn-primary btn-sm flex-1">Save</button>
                    <button type="submit" form="del-t-{{ $t->id }}" class="btn-sm btn text-red-600 hover:bg-red-50" onclick="return confirm('Delete {{ $t->name }}?')">Delete</button>
                </div>
            </form>
            <form id="del-t-{{ $t->id }}" method="POST" action="{{ route('admin.tables.destroy', $t) }}">@csrf @method('DELETE')</form>
        </div>
    @endforeach
</div>
@endsection
