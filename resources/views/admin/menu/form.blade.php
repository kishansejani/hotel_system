@extends('layouts.admin', ['title' => $item->exists ? 'Edit: '.$item->name : 'Add menu item'])

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $item->exists ? route('admin.menu.update', $item) : route('admin.menu.store') }}"
      class="card mx-auto max-w-3xl space-y-5 p-6">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    @if ($errors->any())
        <div class="rounded-xl bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $e)<div>• {{ $e }}</div>@endforeach
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Name</label><input name="name" value="{{ old('name', $item->name) }}" required class="input"></div>
        <div>
            <label class="label">Category</label>
            <select name="category_id" required class="input">
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected(old('category_id', $item->category_id) == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div><label class="label">Price ({{ \App\Models\Setting::get('currency') }})</label><input name="price" type="number" step="0.01" min="0" value="{{ old('price', $item->price) }}" required class="input"></div>
        <div class="sm:col-span-2"><label class="label">Description</label><textarea name="description" rows="3" class="input">{{ old('description', $item->description) }}</textarea></div>
        <div><label class="label">Prep time</label><input name="prep_time" value="{{ old('prep_time', $item->prep_time) }}" placeholder="15–20 min" class="input"></div>
        <div>
            <label class="label">Spice level</label>
            <select name="spice_level" class="input">
                <option value="">—</option>
                @foreach (\App\Models\MenuItem::SPICE_LEVELS as $s)
                    <option @selected(old('spice_level', $item->spice_level) === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label">Stock (portions)</label>
            <input name="stock" type="number" min="0" value="{{ old('stock', $item->stock) }}" placeholder="Leave empty = unlimited" class="input">
            <p class="mt-1 text-xs text-stone-500">When it hits 0 the item turns "not available" automatically.</p>
        </div>
        <div><label class="label">Sort order</label><input name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}" class="input"></div>
    </div>

    <div class="rounded-xl bg-stone-50 p-4">
        <label class="label">Photo</label>
        <div class="flex flex-wrap items-center gap-4">
            @if ($item->image_url)
                <img src="{{ $item->image_url }}" class="size-20 rounded-xl object-cover">
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_image" value="1"> Remove photo</label>
            @endif
            <input type="file" name="image_file" accept="image/*" class="text-sm">
        </div>
        <input name="image_url" type="url" placeholder="…or paste an image URL" class="input mt-3">
    </div>

    <div class="flex flex-wrap gap-6">
        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="is_veg" value="1" @checked(old('is_veg', $item->is_veg)) class="size-4"> Vegetarian</label>
        <label class="flex items-center gap-2 text-sm font-medium"><input type="checkbox" name="is_available" value="1" @checked(old('is_available', $item->is_available)) class="size-4"> Available (ON)</label>
    </div>

    <div class="flex justify-end gap-2 border-t border-stone-100 pt-5">
        <a href="{{ route('admin.menu.index') }}" class="btn-light">Cancel</a>
        <button class="btn-primary">{{ $item->exists ? 'Save changes' : 'Add item' }}</button>
    </div>
</form>
@endsection
