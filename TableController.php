<?php

namespace App\Http\Controllers;

use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TableController extends Controller
{
    public function index()
    {
        $tables = Table::where('restaurant_id', Auth::user()->restaurant_id)
            ->orderBy('number', 'asc')
            ->get();
        return view('tables.index', compact('tables'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'number' => 'required|string|max:50',
            'capacity' => 'nullable|integer|min:1',
        ]);

        Table::create([
            'restaurant_id' => Auth::user()->restaurant_id,
            'number' => $request->number,
            'capacity' => $request->capacity ?? 2,
            'status' => 'available',
        ]);

        return back()->with('success', 'Meja berhasil ditambahkan!');
    }

    public function destroy(Table $table)
    {
        if ($table->restaurant_id !== Auth::user()->restaurant_id) abort(403);
        $table->delete();
        return back()->with('success', 'Meja berhasil dihapus!');
    }
}
