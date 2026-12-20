<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Product;

class ProductController extends Controller
{
    public function index()
    {
        $product=Product::all();
        return response()->json($product);
    }

   public function store(Request $request)
{
    $validated = $request->validate([
        'nom' => 'required|string|max:60',
        'description' => 'nullable|string',
        'prix' => 'required|numeric',
        'contité de stock' => 'required|integer',
        'categorie' => 'required|string',
    ]);

    $product = Product::create($validated);

    return response()->json($product, 201);
}

 public function show($id)
{
    $product = Product::findOrFail($id);
    return response()->json($product);
}

  public function update(Request $request, $id)
{
    $product = Product::findOrFail($id);

    $validated = $request->validate([
        'name' => 'sometimes|required|string|max:255',
        'description' => 'nullable|string',
        'price' => 'sometimes|required|numeric',
        'quantity' => 'sometimes|required|integer',
        'category' => 'sometimes|required|string',
    ]);

    $product->update($validated);

    return response()->json($product);
}
   public function destroy($id)
{
    $product = Product::findOrFail($id);
    $product->delete();

    return response()->json(['message' => 'Produit supprimé avec succès']);
}
}
