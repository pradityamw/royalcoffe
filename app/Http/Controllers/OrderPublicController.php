<?php

namespace App\Http\Controllers;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

class OrderPublicController extends Controller
{
    public function show(string $table_id): View
    {
        $table = CafeTable::where('qr_code', $table_id)->first();
        $categories = Category::orderBy('name')->get();
        $products = Product::where('is_active', true)->orderBy('name')->get();

        return view('order.show', [
            'table' => $table,
            'categories' => $categories,
            'products' => $products,
            'tableIdParam' => $table_id,
        ]);
    }
}
