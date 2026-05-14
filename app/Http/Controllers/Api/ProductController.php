<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    private const LABELS = [
        'name'        => 'Nom',
        'description' => 'Description',
        'category_id' => 'Catégorie',
        'quantity'    => 'Quantité',
        'min_stock'   => 'Stock minimum',
        'price'       => 'Prix',
        'image'       => 'Image',
    ];
    public function index()
    {
        return response()->json(
            Product::with('category')->orderBy('name')->get()
        );
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'category_id' => 'required|exists:categories,id',
            'quantity'    => 'required|integer|min:0',
            'min_stock'   => 'required|integer|min:0',
            'price'       => 'required|numeric|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data = $request->only('name', 'description', 'category_id', 'quantity', 'min_stock', 'price');

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($data);
    AuditLog::record(
            action:     'created',
            entityType: 'product',
            entityId:   $product->id,
            entityName: $product->name,
        );
        return response()->json($product->load('category'), 201);
    }

    public function update(Request $request, Product $product)
    {
        $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'description' => 'nullable|string|max:500',
            'category_id' => 'sometimes|required|exists:categories,id',
            'quantity'    => 'sometimes|required|integer|min:0',
            'min_stock'   => 'sometimes|required|integer|min:0',
            'price'       => 'sometimes|required|numeric|min:0',
            'image'       => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);
    $oldData = $product->only(array_keys(self::LABELS));

        $data = $request->only('name', 'description', 'category_id', 'quantity', 'min_stock', 'price');

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($data);

         $newData = $product->fresh()->only(array_keys(self::LABELS));
        $changes = AuditLog::buildChanges($oldData, $newData, self::LABELS);
 
        if (!empty($changes)) {
            AuditLog::record(
                action:     'updated',
                entityType: 'product',
                entityId:   $product->id,
                entityName: $product->name,
                changes:    $changes,
            );
        }
        return response()->json($product->load('category'));
    }

    public function destroy(Product $product)
    {
        $name = $product->name;
        $id   = $product->id;

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

         AuditLog::record(
            action:     'deleted',
            entityType: 'product',
            entityId:   $id,
            entityName: $name,
        );
        return response()->json(['message' => 'Produit supprimé.']);
    }
}