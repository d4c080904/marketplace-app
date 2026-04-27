<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index()
    {
        $products = Product::with(['store', 'category'])->latest()->get();
        
        return response()->json([
            'success' => true,
            'data'    => $products
        ]);
    }

    public function show($slug)
    {
        $product = Product::with(['store', 'category'])->where('slug', $slug)->first();

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Produk nggak ketemu bro!'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $product
        ]);
    }

    public function store(Request $request)
    {
        // 1. Validasi input
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'required',
            'price' => 'required|numeric',
            'stock' => 'required|integer',
            'category_id' => 'required|exists:categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048'
        ]);

        // 2. Cek apakah user beneran punya toko
        $userStore = $request->user()->store;
        if (!$userStore) {
            return response()->json([
                'success' => false,
                'message' => 'Waduh, lu harus buka toko dulu sebelum jualan!'
            ], 403);
        }

        $data = $request->all();
        $data['slug'] = Str::slug($request->name) . '-' . time();
        $data['store_id'] = $userStore->id;

        // 3. Logika Upload Gambar
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            // Kasih nama unik biar nggak bentrok kalau ada file yang namanya sama
            $filename = time() . '_' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            
            // Simpan ke storage/app/public/products
            $file->storeAs('public/products', $filename);
            $data['image'] = $filename;
        }

        $product = Product::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Produk + Foto berhasil dipajang!',
            'data' => $product
        ]);
    }
}   