<?php

namespace App\Http\Controllers;

use App\Models\Plan;      // Pastikan ini ada
use App\Models\SeoMeta;   // Tambahkan ini jika belum ada
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PlanController extends Controller
{
    public function index()
    {
        $plans = Plan::with('seo')->get(); // Eager loading relasi SEO
        return view('plans.index', compact('plans'));
    }

    public function create()
    {
        return view('plans.create');
    }

    public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'price' => 'required|numeric',
        'features' => 'required|array',
    ]);

    try {
        DB::transaction(function () use ($request) {
            // 1. Simpan Plan
            $plan = \App\Models\Plan::create([
                'name' => $request->name,
                'slug' => \Illuminate\Support\Str::slug($request->name),
                'price' => $request->price,
                'max_products' => $request->max_products ?? 0,
                'features' => $request->features,
                'is_active' => true,
            ]);

            // 2. Simpan SEO Meta (Pakai relasi biar ID-nya otomatis masuk)
            $plan->seoMeta()->create([
                'seo_title' => $request->seo_title,
                'meta_description' => $request->meta_description,
                'meta_keywords' => $request->meta_keywords,
            ]);
        });

        return redirect()->back()->with('success', 'Paket SaaS Berhasil Dipublish!');
    } catch (\Exception $e) {
        dd($e->getMessage()); // Liat error kalo masih gagal
    }
}

    // Fungsi edit, update, dan destroy menyusul setelah ini jalan ya bro
	public function edit(Plan $plan)
	{
		$plan->load('seo');
		return view('plans.edit', compact('plan'));
	}

	public function update(Request $request, Plan $plan)
	{
		DB::transaction(function () use ($request, $plan) {
			// Update Data Paket
			$plan->update([
				'name' => $request->name,
				'price' => $request->price,
				'max_products' => $request->max_products ?? 0,
				'features' => $request->features,
				'is_active' => $request->has('is_active'),
			]);

			// Update atau Create SEO (pake updateOrCreate biar aman)
			$plan->seo()->updateOrCreate(
				['seometaable_id' => $plan->id, 'seometaable_type' => Plan::class],
				[
					'seo_title' => $request->seo_title,
					'meta_description' => $request->meta_description,
					'meta_keywords' => $request->meta_keywords,
				]
			);
		});

		return redirect()->route('plans.index')->with('success', 'Paket berhasil diupdate!');
	}

	public function destroy(Plan $plan)
	{
		DB::transaction(function () use ($plan) {
			$plan->seo()->delete(); // Hapus SEO dulu
			$plan->delete(); // Baru hapus paketnya
		});
		return back()->with('success', 'Paket dihapus!');
	}
}
