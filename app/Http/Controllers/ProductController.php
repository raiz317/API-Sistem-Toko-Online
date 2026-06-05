<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /**
     * List Products
     *
     * Menampilkan daftar produk dengan pagination.
     *
     * @group Product Management
     *
     * @authenticated
     *
     * @queryParam search string Pencarian nama produk.
     * @queryParam page integer Nomor halaman.
     */
    public function index(Request $request)
    {
        $search = $request->search;

        $products = Product::with('category')
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%$search%");
            })
            ->paginate(10);

        return response()->json($products);
    }

    /**
     * Create Product
     *
     * Menambahkan produk baru.
     *
     * @group Product Management
     *
     * @authenticated
     *
     * @bodyParam category_id integer required ID kategori. Example: 1
     * @bodyParam name string required Nama produk. Example: Laptop ASUS
     * @bodyParam description string required Deskripsi produk.
     * @bodyParam price integer required Harga produk. Example: 7000000
     * @bodyParam stock integer required Stok produk. Example: 15
     * @bodyParam image file Gambar produk.
     */
    public function store(Request $request)
    {
        $request->validate([
            'category_id' => 'required',
            'name' => 'required',
            'description' => 'required',
            'price' => 'required',
            'stock' => 'required',
            'image' => 'nullable|image',
        ]);

        $image = null;

        if ($request->hasFile('image')) {
            $image = $request->file('image')
                ->store('products', 'public');
        }

        $product = Product::create([
            'category_id' => $request->category_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'stock' => $request->stock,
            'image' => $image,
        ]);

        return response()->json($product);
    }

    /**
     * Show Product
     *
     * Menampilkan detail produk.
     *
     * @group Product Management
     *
     * @authenticated
     *
     * @response 200 {
     *   "id": 1,
     *   "category_id": 1,
     *   "name": "Product Name",
     *   "description": "Product Description",
     *   "price": 10000,
     *   "stock": 10,
     *   "image": "products/image.jpg",
     *   "created_at": "2023-01-01 00:00:00",
     *   "updated_at": "2023-01-01 00:00:00"
     * }
     */
    public function show(Product $product)
    {
        return response()->json(
            $product->load('category')
        );
    }

    /**
     * Update Product
     *
     * Mengubah data produk.
     *
     * @group Product Management
     *
     * @authenticated
     */
    public function update(Request $request, Product $product)
    {
        // dd($request->all());
        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')
                    ->delete($product->image);
            }

            $product->image =
                $request->file('image')
                    ->store('products', 'public');
        }

        $product->update($request->except('image'));

        $product->save();

        return response()->json($product);
    }

    /**
     * Delete Product
     *
     * Menghapus produk.
     *
     * @group Product Management
     *
     * @authenticated
     */
    public function destroy(Product $product)
    {
        if ($product->image) {
            Storage::disk('public')
                ->delete($product->image);
        }

        $product->delete();

        return response()->json([
            'message' => 'Deleted',
        ]);
    }
}
