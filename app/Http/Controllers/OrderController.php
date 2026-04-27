<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    // Fungsi buat liat daftar pesanan yang udah di-checkout (History)
    public function index(Request $request)
    {
        $user = $request->user();

        // Ambil semua order yang statusnya BUKAN 'pending' (berarti sudah checkout)
        $orders = Order::with('orderItems.product')
            ->where('user_id', $user->id)
            ->where('status', '!=', 'pending')
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar riwayat pesanan lu nih bro.',
            'data' => $orders
        ]);
    }
}