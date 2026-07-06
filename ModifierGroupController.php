<?php

namespace App\Http\Controllers;

use App\Models\ModifierGroup;
use App\Models\ModifierItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class ModifierGroupController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $groups = ModifierGroup::where('restaurant_id', $user->restaurant_id)
            ->with('items')
            ->latest()
            ->get();

        return view('modifiers.index', compact('groups'));
    }

    public function create()
    {
        return view('modifiers.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'is_required' => 'nullable',
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string',
            'items.*.extra_price' => 'required|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($request) {
                /** @var \App\Models\User $user */
                $user = Auth::user();

                $group = ModifierGroup::create([
                    'restaurant_id' => $user->restaurant_id,
                    'name' => $request->name,
                    'is_required' => $request->has('is_required'),
                ]);

                foreach ($request->items as $item) {
                    $group->items()->create([
                        'name' => $item['name'],
                        'extra_price' => $item['extra_price'] ?? 0,
                    ]);
                }
            });

            return redirect()->route('modifier-groups.index')->with('success', 'Variasi berhasil disimpan!');

        } catch (\Exception $e) {
            // Kalau gagal, kita intip errornya di layar
            dd("Error Database: " . $e->getMessage());
        }
    }

   public function edit(ModifierGroup $modifierGroup)
{
    // Load relasi items-nya (asumsi nama relasi di model adalah 'modifiers')
    $modifierGroup->load('items');
    return view('modifiers.edit', compact('modifierGroup'));
}

    public function update(Request $request, ModifierGroup $modifierGroup)
{
    /** @var \App\Models\User $user */
    $user = Auth::user();

    if ($modifierGroup->restaurant_id !== $user->restaurant_id) {
        abort(403);
    }

    $request->validate([
        'name' => 'required|string|max:255',
        'modifier_names' => 'required|array|min:1',
        'extra_prices' => 'required|array|min:1',
    ]);

    try {
        DB::transaction(function () use ($request, $modifierGroup) {
            // 1. Update Nama Grup
            $modifierGroup->update([
                'name' => $request->name,
                'is_required' => $request->is_required == "1",
            ]);

            // 2. Hapus yang lama, kita ganti baru semua (Cara paling aman)
            $modifierGroup->items()->delete();

            // 3. Loop berdasarkan nama pilihan
            foreach ($request->modifier_names as $key => $name) {
                if (!empty($name)) {
                    $modifierGroup->items()->create([
                        'name' => $name,
                        'extra_price' => $request->extra_prices[$key] ?? 0,
                    ]);
                }
            }
        });

        return redirect()->route('modifier-groups.index')->with('success', 'Variasi diperbarui!');
    } catch (\Exception $e) {
        // Balikin ke halaman sebelumnya dengan pesan error asli
        return back()->withInput()->with('error', 'Gagal update: ' . $e->getMessage());
    }
}

    public function destroy(ModifierGroup $modifierGroup)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($modifierGroup->restaurant_id !== $user->restaurant_id) {
            abort(403);
        }

        $modifierGroup->delete();
        return redirect()->route('modifier-groups.index')->with('success', 'Variasi dihapus!');
    }
}
