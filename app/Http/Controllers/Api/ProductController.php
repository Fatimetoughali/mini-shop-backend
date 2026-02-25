<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use CloudinaryLabs\CloudinaryLaravel\Facades\Cloudinary;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('category');

        if ($request->has('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        // Filtre par catégorie
        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filtre par prix min
        if ($request->has('min_price')) {
            $query->where('price', '>=', $request->min_price);
        }

        // Filtre par prix max
        if ($request->has('max_price')) {
            $query->where('price', '<=', $request->max_price);
        }

        return $query->paginate(10);
    }

    public function store(Request $request)
    {
        try {
            // 1. Validation des données
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'required|string',
                'price' => 'required|numeric',
                'category_id' => 'required|exists:categories,id',
                'stock' => 'nullable|integer|min:0',
                'image' => 'nullable'
            ]);

            // 2. Gestion de l'image avec Cloudinary
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                if ($file->isValid()) {
                    // Utilisation directe de l'API Cloudinary SDK
                    $result = cloudinary()->uploadApi()->upload($file->getRealPath());
                    $validated['image'] = $result['secure_url'];
                }
            }

            // 3. Création du produit
            $product = Product::create($validated);

            return response()->json($product, 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur : ' . $e->getMessage(),
                'debug' => [
                    'file' => $e->getFile(),
                    'line' => $e->getLine()
                ]
            ], 500);
        }
    }

    public function show($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'message' => 'Produit non trouvé'
            ], 404);
        }

        return $product;
    }
    public function update(Request $request, $id)
    {
        try {
            $product = Product::findOrFail($id);

            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'description' => 'sometimes|string',
                'price' => 'sometimes|numeric',
                'category_id' => 'sometimes|exists:categories,id',
                'stock' => 'nullable|integer|min:0',
                'image' => 'nullable|image|mimes:jpg,png,jpeg,webp,gif|max:5120'
            ]);

            if ($request->hasFile('image')) {
                $file = $request->file('image');
                if ($file->isValid()) {
                    $result = cloudinary()->uploadApi()->upload($file->getRealPath());
                    $validated['image'] = $result['secure_url'];
                }
            }

            $product->update($validated);

            return $product;
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Erreur lors de la modification: ' . $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function destroy($id)
    {
        Product::destroy($id);
        return response()->json(['message' => 'Produit supprimé']);
    }
}
