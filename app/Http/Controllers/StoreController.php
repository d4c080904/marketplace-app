<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StoreController extends Controller
{
    // Fungsi buat bikin toko baru
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:stores',
            'description' => 'nullable|string',
        ]);

        $user = $request->user();

        // Cek kalau user sudah punya toko
        if ($user->store) {
            return response()->json(['message' => 'Lu udah punya toko, bro!'], 400);
        }

        $store = Store::create([
            'user_id' => $user->id,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
        ]);

        // Ubah role user jadi seller secara otomatis kalau mau
        $user->update(['role' => 'seller']);

        return response()->json([
            'message' => 'Toko berhasil dibuka! Selamat jualan.',
            'data' => $store
        ], 201);
    }

    // Fungsi buat liat profil toko sendiri
    public function myStore(Request $request)
    {
        $store = $request->user()->store;

        if (!$store) {
            return response()->json(['message' => 'Lu belum punya toko.'], 404);
        }

        return response()->json(['data' => $store]);
    }
}