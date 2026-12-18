<?php

namespace App\Http\Controllers;

use App\Models\Meal;
use App\Models\MealPackage;

class HomeController extends Controller
{
    public function __invoke()
    {
        $featured = Meal::query()->active()->where('is_featured', true)->with('ingredients.stock')->orderBy('sort_order')->take(4)->get();
        $packages = MealPackage::query()->where('is_active', true)->orderBy('sort_order')->get();

        return view('home', compact('featured', 'packages'));
    }
}
