<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = collect(Setting::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => Setting::get($k)]);

        return view('admin.settings', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'restaurant_name' => ['required', 'string', 'max:80'],
            'restaurant_tagline' => ['nullable', 'string', 'max:120'],
            'currency' => ['required', 'string', 'max:5'],
            'tax_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'wifi_name' => ['nullable', 'string', 'max:60'],
            'wifi_password' => ['nullable', 'string', 'max:60'],
            'google_review_url' => ['nullable', 'url', 'max:500'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000'],
            'owner_whatsapp' => ['nullable', 'string', 'max:20'],
            'public_url' => ['nullable', 'url', 'max:200'],
        ]);

        Setting::put($data);

        return back()->with('success', 'Settings saved.');
    }
}
