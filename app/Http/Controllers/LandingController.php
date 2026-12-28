<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        $featuredProducts = Product::query()
            ->active()
            ->featured()
            ->latest()
            ->take(6)
            ->get();

        if ($featuredProducts->isEmpty()) {
            $featuredProducts = Product::query()->active()->latest()->take(6)->get();
        }

        $categoryCounts = Product::query()
            ->active()
            ->selectRaw('category, COUNT(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        $totalActiveProducts = Product::query()->active()->count();
        $featuredCount = Product::query()->active()->featured()->count();
        $heroProduct = $featuredProducts->first();
        $settings = Setting::allCached();

        return view('landing', [
            'featuredProducts' => $featuredProducts,
            'heroProduct' => $heroProduct,
            'categoryCounts' => $categoryCounts,
            'totalActiveProducts' => $totalActiveProducts,
            'featuredCount' => $featuredCount,
            'settings' => $settings,
        ]);
    }
}
