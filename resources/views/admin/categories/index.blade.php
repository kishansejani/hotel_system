@extends('layouts.admin', ['title' => 'Categories'])

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.categories.store') }}" class="card h-fit space-y-4 p-5">
        @csrf
        <h3 class="font-bold">Add category</h3>
        <div><label class="label">Name</label><input name="name" required class="input" placeholder="e.g. Soups"></div>
        <div><label class="label">Sort order</label><input name="sort_order" type="number" min="0" value="{{ $categories->count() }}" class="input"></div>
        <input type="hidden" name="is_active" value="1">
        <button class="btn-primary w-full">Add</button>
    </form>

    <div class="card overflow-hidden lg:col-span-2">
        <table class="table-basic">
            <thead><tr><th>Name</th><th>Order</th><th>Items</th><th>Visible</th><th></th></tr></thead>
            <tbody>
            @foreach ($categories as $c)
                <tr x-data="{ edit: false }">
                    <td colspan="5" class="!p-0">
                        <form method="POST" action="{{ route('admin.categories.update', $c) }}" class="grid grid-cols-[1fr_80px_60px_70px_auto] items-center gap-3 px-4 py-3">
                            @csrf @method('PUT')
                            <input name="name" value="{{ $c->name }}" class="input py-1.5" :readonly="!edit" :class="!edit && 'ring-0 bg-transparent px-0 font-semibold'">
                            <input name="sort_order" type="number" min="0" value="{{ $c->sort_order }}" class="input py-1.5" :readonly="!edit" :class="!edit && 'ring-0 bg-transparent px-0'">
                            <a href="{{ route('admin.menu.index', ['category' => $c->id]) }}" class="text-brand-700 underline">{{ $c->menu_items_count }}</a>
                            <label class="flex items-center"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($c->is_active) onchange="this.form.submit()" class="size-4 rounded text-brand-600"></label>
                            <div class="flex justify-end gap-2">
                                <button type="button" x-show="!edit" @click="edit = true" class="btn-light btn-sm">Edit</button>
                                <button x-show="edit" x-cloak class="btn-primary btn-sm">Save</button>
                                <button type="submit" form="del-{{ $c->id }}" class="btn-sm btn text-red-600 hover:bg-red-50" onclick="return confirm('Delete this category?')">Delete</button>
                            </div>
                        </form>
                        <form id="del-{{ $c->id }}" method="POST" action="{{ route('admin.categories.destroy', $c) }}">@csrf @method('DELETE')</form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
