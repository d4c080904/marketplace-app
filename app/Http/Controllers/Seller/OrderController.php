<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $store = $request->user()->store;

        if (!$store) {
            return response()->json(['message' => 'Lu belum punya toko bro.'], 403);
        }

        // Ambil barang yang dipesan orang lain tapi KHUSUS yang punya toko ini
        $incomingOrders = OrderItem::with(['order.user', 'product'])
            ->whereHas('product', function($query) use ($store) {
                $query->where('store_id', $store->id);
            })
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar pesanan masuk ke toko lu.',
            'data' => $incomingOrders
        ]);
    }
}