<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * TAMPILKAN SEMUA SETTING
     */
    public function index(Request $request)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $settings = Setting::query();

        // Search
        $settings->when($request->search, function (Builder $query) use ($request) {
            $query->where('attribute', 'LIKE', "%{$request->search}%")
                ->orWhere('value', 'LIKE', "%{$request->search}%");
        });

        $settings = $settings->latest()->paginate(30);

        return view('admin.settings.index', compact('settings'));
    }

    public function create()
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        return view('admin.settings.create');
    }

    public function store(Request $request)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $validated = $request->validate([
            'attribute' => ['required', 'string', 'unique:settings,attribute'],
            'value'     => ['required', 'string'],
        ]);

        Setting::create($validated);

        return redirect()->route('admin.settings.index')
            ->with('success', 'Berhasil menambah setting!');
    }

    public function edit(Setting $setting)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        return view('admin.settings.edit', compact('setting'));
    }

    public function update(Request $request, Setting $setting)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $validated = $request->validate([
            'attribute' => ['required', 'string'],
            'value'     => ['required', 'string'],
        ]);

        $setting->update($validated);

        return redirect()->route('admin.settings.index')
            ->with('success', 'Berhasil mengedit setting!');
    }

    public function destroy(Setting $setting)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        $setting->delete();

        return redirect()->route('admin.settings.index')
            ->with('success', 'Berhasil menghapus setting!');
    }

    /**
     * ✅ FINAL TOGGLE
     * Route: PATCH /admin/settings/toggle/{attribute}
     */
    public function toggle($attribute)
    {
        abort_if(auth()->user()->role_id !== User::SUPER_ADMIN, 404);

        // Cari setting sesuai attribute
        $setting = Setting::where('attribute', $attribute)->firstOrFail();

        // Toggle status
        $setting->update([
            'value' => $setting->value === 'on' ? 'off' : 'on'
        ]);

        return back()->with('success', "Status {$setting->attribute} berhasil diubah!");
    }
}
