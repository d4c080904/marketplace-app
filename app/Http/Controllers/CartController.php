<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    /**
     * 1. Tambah Barang ke Keranjang
     */
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $user = $request->user();
        $product = Product::find($request->product_id);

        // Cari atau buat Order dengan status 'pending' sebagai keranjang
        $order = Order::firstOrCreate(
            ['user_id' => $user->id, 'status' => 'pending'],
            ['total_price' => 0]
        );

        // Tambah/Update item di keranjang
        OrderItem::updateOrCreate(
            ['order_id' => $order->id, 'product_id' => $product->id],
            [
                'quantity' => DB::raw("quantity + $request->quantity"),
                'price' => $product->price
            ]
        );

        // Update total harga di keranjang
        $order->increment('total_price', $product->price * $request->quantity);

        return response()->json([
            'success' => true,
            'message' => 'Barang berhasil masuk keranjang!',
            'data' => [
                'product' => $product->name,
                'added_qty' => $request->quantity,
                'total_cart_price' => $order->total_price
            ]
        ]);
    }

    /**
     * 2. Lihat Isi Keranjang
     */
    public function getCart(Request $request)
    {
        $user = $request->user();

        $cart = Order::with('orderItems.product')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if (!$cart) {
            return response()->json([
                'success' => true,
                'message' => 'Keranjang lu kosong, belanja yuk!',
                'data' => []
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $cart
        ]);
    }

    /**
     * 3. Hapus Item dari Keranjang
     */
    public function removeFromCart($id)
    {
        $item = OrderItem::find($id);

        if (!$item) {
            return response()->json([
                'success' => false,
                'message' => 'Barangnya emang udah nggak ada di keranjang.'
            ], 404);
        }

        // Kurangi total harga di Order sebelum dihapus
        $order = $item->order;
        $order->decrement('total_price', $item->price * $item->quantity);

        $item->delete();

        return response()->json([
            'success' => true,
            'message' => 'Item berhasil dibuang!'
        ]);
    }

    /**
     * 4. Fungsi buat Checkout (Proses Pembayaran & Potong Stok)
     */
    public function checkout(Request $request)
    {
        $user = $request->user();

        // Cari keranjang yang aktif
        $order = Order::with('orderItems.product')
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->first();

        // Proteksi kalau keranjang kosong
        if (!$order || $order->orderItems()->count() == 0) {
            return response()->json(['message' => 'Keranjang kosong!'], 400);
        }

        // LOGIKA PENGURANGAN STOK
        foreach ($order->orderItems as $item) {
            $product = $item->product;
            
            // Cek apakah stok cukup sebelum dipotong
            if ($product->stock < $item->quantity) {
                return response()->json([
                    'success' => false,
                    'message' => "Stok produk {$product->name} nggak cukup bro!"
                ], 400);
            }

            // Kurangi stoknya di database
            $product->decrement('stock', $item->quantity);
        }

        // Update status order jadi processing
        $order->update(['status' => 'processing']);

        return response()->json([
            'success' => true,
            'message' => 'Checkout Berhasil & Stok Terupdate!',
            'order_id' => $order->id,
            'total_bayar' => $order->total_price
        ]);
    }
}