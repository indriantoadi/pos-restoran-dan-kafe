<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function index()
    {
        return view('kitchen.index');
    }

    // API buat ngambil data pesanan
    public function getOrders()
    {
        // Ambil order yang paid (baru dibayar) ATAU cooking (lagi dimasak)
        $orders = Order::whereIn('status', ['paid', 'cooking'])
                    ->with(['items.product', 'table'])
                    ->orderBy('created_at', 'asc')
                    ->get()
                    ->map(function ($order) {
                        // Memastikan nomor meja terbawa ke JSON frontend
                        $order->table_number = $order->table ? $order->table->number : $order->table_number;
                        return $order;
                    });

        return response()->json($orders);
    }

    // API buat update status pesanan
    public function updateStatus(Request $request, $id)
    {
        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);
        return response()->json(['success' => true]);
    }
}
