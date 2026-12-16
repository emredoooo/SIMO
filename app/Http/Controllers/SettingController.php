<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $settings = Setting::query()->pluck('value', 'key');
        $warehouses = Warehouse::query()->get();

        return view('settings.index', compact('settings', 'warehouses'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'optik_name' => ['required', 'string', 'max:100'],
            'price_cipher' => ['required', 'string', 'size:10'],
            'commission_exam' => ['required', 'integer', 'min:0'],
            'commission_facet' => ['required', 'integer', 'min:0'],
            'commission_sales_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'branch_target' => ['required', 'integer', 'min:0'],
            'brand_primary' => ['required', 'string', 'max:20'],
            'brand_accent' => ['required', 'string', 'max:20'],
        ]);

        foreach ($data as $key => $val) {
            Setting::setValue($key, $val);
        }

        return back()->with('success', 'Pengaturan SIMO berhasil disimpan.');
    }
}
