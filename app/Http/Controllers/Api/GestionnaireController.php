<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Models\AuditLog; 

class GestionnaireController extends Controller
{

    public function stats()
    {
        $products = Product::with('category')->get();

        $lowStock = $products->filter(fn($p) => $p->quantity <= $p->min_stock);

        return response()->json([
            'total_products'   => $products->count(),
            'total_categories' => Category::count(),
            'total_stock_value'=> round($products->sum(fn($p) => $p->quantity * $p->price), 2),
            'low_stock_count'  => $lowStock->count(),
            'low_stock_products' => $lowStock->values(),   
        ]);
    }

    public function updateQuantity(Request $request, Product $product)
    {
        $request->validate([
            'quantity' => 'required|integer|min:0',
        ]);

        $ancienneQuantite = $product->quantity;

        $product->update([
            'quantity' => $request->quantity,
        ]);

        AuditLog::record(
    action:     'updated',
    entityType: 'product',
    entityId:   $product->id,
    entityName: $product->name,
    changes:    [[
        'field'     => 'quantity',
        'label'     => 'Quantité',
        'old_value' => $ancienneQuantite,
        'new_value' => $product->quantity,
    ]],
);

        return response()->json([
            'message'           => 'Quantité mise à jour avec succès.',
            'product'           => $product->load('category'),
            'ancienne_quantite' => $ancienneQuantite,
            'nouvelle_quantite' => $product->quantity,
            'alerte'            => $product->quantity <= $product->min_stock,
        ]);
    }
}
