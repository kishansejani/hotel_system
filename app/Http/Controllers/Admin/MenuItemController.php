<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MenuItemController extends Controller
{
    public function index(Request $request)
    {
        $items = MenuItem::with('category')
            ->when($request->category, fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->q, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('category_id')->orderBy('sort_order')->orderBy('name')
            ->paginate(30)->withQueryString();

        return view('admin.menu.index', [
            'items' => $items,
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.menu.form', [
            'item' => new MenuItem(['is_available' => true, 'is_veg' => true]),
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request)
    {
        MenuItem::create($this->validated($request));

        return redirect()->route('admin.menu.index')->with('success', 'Menu item added.');
    }

    public function edit(MenuItem $menuItem)
    {
        return view('admin.menu.form', [
            'item' => $menuItem,
            'categories' => Category::orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, MenuItem $menuItem)
    {
        $menuItem->update($this->validated($request, $menuItem));

        return redirect()->route('admin.menu.index')->with('success', 'Menu item updated.');
    }

    public function destroy(MenuItem $menuItem)
    {
        $this->deleteImage($menuItem->image);
        $menuItem->delete();

        return back()->with('success', 'Menu item deleted.');
    }

    /** Quick ON/OFF availability switch. */
    public function toggle(MenuItem $menuItem)
    {
        $menuItem->is_available = ! $menuItem->is_available;
        if ($menuItem->is_available && $menuItem->stock === 0) {
            $menuItem->stock = null; // turning back on clears an "out of stock" lock
        }
        $menuItem->save();

        if (request()->wantsJson()) {
            return response()->json(['is_available' => $menuItem->is_available]);
        }

        return back()->with('success', $menuItem->name.' is now '.($menuItem->is_available ? 'available' : 'not available').'.');
    }

    private function validated(Request $request, ?MenuItem $item = null): array
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'prep_time' => ['nullable', 'string', 'max:30'],
            'spice_level' => ['nullable', 'string', 'max:30'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image_file' => ['nullable', 'image', 'max:3072'],
            'image_url' => ['nullable', 'url', 'max:500'],
        ]);

        $data['is_veg'] = $request->boolean('is_veg');
        $data['is_available'] = $request->boolean('is_available');
        $data['sort_order'] = $data['sort_order'] ?? 0;

        if ($request->hasFile('image_file')) {
            $this->deleteImage($item?->image);
            $data['image'] = $request->file('image_file')->store('menu', 'public');
        } elseif (! empty($data['image_url'])) {
            $this->deleteImage($item?->image);
            $data['image'] = $data['image_url'];
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($item?->image);
            $data['image'] = null;
        }

        unset($data['image_file'], $data['image_url']);

        return $data;
    }

    private function deleteImage(?string $path): void
    {
        if ($path && ! Str::startsWith($path, ['http://', 'https://'])) {
            Storage::disk('public')->delete($path);
        }
    }
}
