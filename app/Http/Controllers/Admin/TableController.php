<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Services\QrCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TableController extends Controller
{
    public function index()
    {
        $tables = DiningTable::withCount(['openOrders'])->orderBy('code')->get();

        return view('admin.tables.index', compact('tables'));
    }

    public function show(DiningTable $table)
    {
        $table->load(['orders' => fn ($q) => $q->with('items')->latest()->take(20)]);

        return view('admin.tables.show', compact('table'));
    }

    public function store(Request $request)
    {
        DiningTable::create($this->validated($request));

        return back()->with('success', 'Table added. Print its QR code from the list.');
    }

    public function update(Request $request, DiningTable $table)
    {
        $table->update($this->validated($request, $table));

        return redirect()->route('admin.tables.index')->with('success', 'Table updated.');
    }

    public function destroy(DiningTable $table)
    {
        if ($table->openOrders()->exists()) {
            return back()->with('error', 'This table has an unpaid bill. Settle it first.');
        }
        $table->delete();

        return back()->with('success', 'Table deleted.');
    }

    public function qr(DiningTable $table, QrCode $qr)
    {
        return response($qr->svg($table->url, (int) request('size', 300)))
            ->header('Content-Type', 'image/svg+xml')
            ->header('Content-Disposition', 'inline; filename="qr-'.$table->code.'.svg"');
    }

    public function printAll(QrCode $qr)
    {
        $tables = DiningTable::where('is_active', true)->orderBy('code')->get();

        return view('admin.tables.print', compact('tables', 'qr'));
    }

    private function validated(Request $request, ?DiningTable $table = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('dining_tables', 'code')->ignore($table?->id)],
            'name' => ['nullable', 'string', 'max:50'],
            'seats' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return [
            'code' => $data['code'],
            'name' => $data['name'] ?: 'Table '.$data['code'],
            'seats' => $data['seats'] ?? 4,
            'is_active' => $request->boolean('is_active', true),
        ];
    }
}
