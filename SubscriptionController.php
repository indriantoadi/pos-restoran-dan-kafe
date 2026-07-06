<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Subscription;
use Carbon\Carbon;

use Illuminate\Support\Facades\Auth;
use App\Models\Plan;
use App\Models\Restaurant;
class SubscriptionController extends Controller
{
    /**
     * Tampilkan semua pesanan paket (Monitoring Finance)
     */
    public function index()
    {
        $user = Auth::user();
        // 1. REVISI SECURITY: Cuma Super Admin, Finance, dan Sales (view only) yang bisa masuk
        if (!in_array($user->role, ['super administrator', 'administrator', 'sales'])) {
            abort(403, 'Akses ditolak!');
        }

        // 2. REVISI QUERY: Pake with() untuk restaurant dan plan biar loading cepet (Eager Loading)
        $subscriptions = Subscription::with(['restaurant', 'plan'])
                        ->orderBy('created_at', 'desc')
                        ->get();

        return view('subscriptions.index', compact('subscriptions'));
    }

    /**
     * Fungsi Aktivasi: Konfirmasi Pembayaran
     */
    public function activate($id)
    {
        $user = Auth::user();
        // 3. REVISI SECURITY: Sales BISA LIHAT tapi TIDAK BISA KONFIRMASI (hanya Finance & Super Admin)
        if (!in_array($user->role, ['super administrator', 'finance'])) {
            return back()->with('error', 'Hanya tim Finance yang bisa konfirmasi pembayaran!');
        }

        $sub = Subscription::findOrFail($id);

        if ($sub->status === 'active') {
            return back()->with('error', 'Paket ini sudah aktif!');
        }

        // 4. REVISI LOGIC: Set Start & Expired Date
        // Gunakan addMonths(1) agar lebih akurat menghitung bulan
        $sub->update([
            'status' => 'active',
            'start_date' => now(),
            'expired_date' => now()->addMonths(1),
        ]);

        return back()->with('success', 'Pembayaran Kedai ' . $sub->restaurant->name . ' Berhasil Dikonfirmasi!');
    }

    /**
     * Hapus Pesanan
     */
    public function destroy($id)
    {
        $user = Auth::user();
        // 5. REVISI SECURITY: Hanya Super Admin yang boleh hapus riwayat transaksi
        if ($user->role !== 'super administrator') {
            return back()->with('error', 'Hanya Super Admin yang bisa menghapus riwayat!');
        }

        $sub = Subscription::findOrFail($id);
        $sub->delete();

        return back()->with('success', 'Data transaksi berhasil dihapus.');
    }
    public function edit()
{
    $user = Auth::user();
    // Mengambil data kedai milik user yang sedang login
    $restaurant = $user->restaurant;
    return view('kedai.settings', compact('restaurant'));
}

public function update(Request $request)
{
   $user = Auth::user();
    // Mengambil data kedai milik user yang sedang login
    $restaurant = $user->restaurant;

    $request->validate([
        'name' => 'required|string|max:255',
        'phone' => 'nullable|string|max:20',
        'address' => 'nullable|string',
        'logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
    ]);

    $data = $request->only(['name', 'phone', 'address']);

    if ($request->hasFile('logo')) {
        // Hapus logo lama jika ada
        if ($restaurant->logo) {
            \Storage::disk('public')->delete($restaurant->logo);
        }
        $data['logo'] = $request->file('logo')->store('logos', 'public');
    }

    $restaurant->update($data);

    return back()->with('success', 'Profil kedai berhasil diperbarui!');
}
    public function billing() {
    $plans = Plan::where('is_active', true)->where('price', '>', 0)->get();
    $user = Auth::user();
    $currentSubscription = $user->restaurant->subscriptions()->where('status', 'active')->first();

    return view('kedai.billing', compact('plans', 'currentSubscription'));
}

public function upgrade(Request $request) {
    $plan = Plan::findOrFail($request->plan_id);
    $user = Auth::user();
    $restaurant = $user->restaurant;

    // 1. Matikan subscription yang lama (Trial)
    $restaurant->subscriptions()->update(['status' => 'expired']);

    // 2. Buat subscription baru (Status pending/waiting payment jika ada payment gateway)
    Subscription::create([
        'restaurant_id' => $restaurant->id,
        'plan_id' => $plan->id,
        'status' => 'active', // Langsung active jika manual, atau 'pending' jika lewat Midtrans
        'starts_at' => now(),
        'ends_at' => now()->addDays($plan->duration_days),
    ]);

    return redirect()->route('dashboard')->with('success', 'Berhasil upgrade ke paket ' . $plan->name);
}
}
