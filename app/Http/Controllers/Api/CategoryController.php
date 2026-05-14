<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    private const LABELS = [
        'name'        => 'Nom',
        'description' => 'Description',
    ];

    public function index()
    {
        return response()->json(Category::withCount('products')->orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'        => 'required|string|max:255|unique:categories,name',
            'description' => 'nullable|string|max:500',
        ]);

        $category = Category::create($request->only('name', 'description'));
        AuditLog::record(
            action:     'created',
            entityType: 'category',
            entityId:   $category->id,
            entityName: $category->name,
        );

        return response()->json($category, 201);
    }

    public function update(Request $request, Category $category)
    {
        $request->validate([
            'name'        => 'sometimes|required|string|max:255|unique:categories,name,' . $category->id,
            'description' => 'nullable|string|max:500',
        ]);
        $oldData = $category->only(array_keys(self::LABELS));
        $category->update($request->only('name', 'description'));

        $newData = $category->fresh()->only(array_keys(self::LABELS));
        $changes = AuditLog::buildChanges($oldData, $newData, self::LABELS);

        if (!empty($changes)) {
            AuditLog::record(
                action:     'updated',
                entityType: 'category',
                entityId:   $category->id,
                entityName: $category->name,
                changes:    $changes,
            );
        }

        return response()->json($category);
    }

    public function destroy(Category $category)
    {
        if ($category->products()->count() > 0) {
            return response()->json(
                ['message' => 'Impossible de supprimer une catégorie contenant des produits.'],
                422
            );
        }  
        $name = $category->name;
        $id   = $category->id;


        $category->delete();

         AuditLog::record(
            action:     'deleted',
            entityType: 'category',
            entityId:   $id,
            entityName: $name,
        );


        return response()->json(['message' => 'Catégorie supprimée.']);
    }
}


