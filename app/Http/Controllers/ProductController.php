<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $products = Product::with('category:id,name')->get();
        if ($request->user() && $request->user()->role->name === 'user') {
            $products->makeHidden('cost_price');
        }
        return response()->json($products);
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'name'        => 'required|string|max:255',
            'sku'         => 'nullable|string|max:100',
            'cost_price'  => 'nullable|numeric|min:0|max:9999999999999',
            'price'       => 'required|numeric|min:0|max:9999999999999',
            'stock'       => 'nullable|integer|min:0|max:999999999',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'price.required' => 'Harga jual wajib diisi.',
            'price.max'      => 'Harga jual tidak boleh melebihi batas maksimal.',
            'cost_price.max' => 'Harga beli tidak boleh melebihi batas maksimal.',
            'stock.max'      => 'Jumlah stok tidak boleh melebihi 999.999.999.',
            'image.image'    => 'File harus berupa gambar.',
            'image.mimes'    => 'Format gambar harus jpeg, png, jpg, atau webp.',
            'image.max'      => 'Ukuran gambar maksimal 2 MB.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateProduct($request);

        $validated['tenant_id'] = $request->user()->tenant_id;

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($validated);

        ActivityLog::record('CREATE', "Menambah produk: {$product->name}", $product, null, $product->toArray());

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'data'    => $product->load('category:id,name'),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $product = Product::with('category:id,name')->findOrFail($id);
        if ($request->user() && $request->user()->role->name === 'user') {
            $product->makeHidden('cost_price');
        }
        return response()->json($product);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $this->validateProduct($request);

        if ($request->hasFile('image')) {
            // Hapus foto lama
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $before = $product->toArray();
        $product->update($validated);

        ActivityLog::record('UPDATE', "Mengubah produk: {$product->name}", $product, $before, $product->fresh()->toArray());

        return response()->json([
            'message' => 'Produk berhasil diubah.',
            'data'    => $product->load('category:id,name'),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        ActivityLog::record('DELETE', "Menghapus produk: {$product->name}", $product, $product->toArray(), null);
        $product->delete();

        return response()->json(['message' => 'Produk berhasil dihapus.']);
    }
}
